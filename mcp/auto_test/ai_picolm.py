from __future__ import annotations

import json
import os
import re
import shlex
import subprocess
import threading
import time
from pathlib import Path
from typing import Any, Optional

from mcp.auto_test.ai_common import AiDecision, parse_decision_from_model_text

_PREWARM_LOCK = threading.Lock()
_PREWARM_STARTED = False

# TOON is only for files on disk (test_steps.toon, reports). Picolm --json is separate: it constrains
# the *model's stdout* to JSON grammar. This hint stops small models from echoing the input blob.
_PICOLM_OUTPUT_RULES = (
    "\n\nReply rules: (1) Output exactly ONE JSON object, not an array. "
    '(2) Keys: "action", "locator". Optional: "locators", "value", "url_contains". '
    "(3) Do not repeat or summarize the input step/page JSON above. "
    "(4) Output MUST be compact one-line minified JSON (no newlines, no markdown, no bullets). "
    '(5) Example shape: {"action":"assert_visible","locator":{"kind":"role","role":"link","name":"ログイン"}}'
)


def _env_truthy(raw: Optional[str]) -> bool:
    if raw is None:
        return False
    return raw.strip().lower() in ("1", "true", "yes", "on", "y")


def _extra_args_from_env() -> list[str]:
    raw = (os.environ.get("PICOLM_EXTRA_ARGS") or "").strip()
    if not raw:
        return []
    try:
        return shlex.split(raw, posix=os.name != "nt")
    except ValueError:
        return raw.split()


def _resolved_model_path(model: str, cwd: Optional[str]) -> Optional[Path]:
    p = Path(model)
    if p.is_file():
        return p.resolve()
    if cwd:
        q = Path(cwd) / model
        if q.is_file():
            return q.resolve()
    return None


def schedule_picolm_prewarm_once() -> None:
    """
    PicoLM exits after each run (no resident server). We cannot keep weights in RAM across
    subprocess calls. Reading the .gguf into the OS page cache speeds the next mmap a bit.

    Set PICOLM_PREWARM=0 to disable. Runs once per Python process, in a daemon thread.
    """
    global _PREWARM_STARTED
    if not _env_truthy(os.environ.get("PICOLM_PREWARM", "1")):
        return
    with _PREWARM_LOCK:
        if _PREWARM_STARTED:
            return
        _PREWARM_STARTED = True
    model = (os.environ.get("PICOLM_MODEL") or "").strip()
    cwd = (os.environ.get("PICOLM_CWD") or "").strip() or None
    path = _resolved_model_path(model, cwd) if model else None
    if path is None:
        return

    def _run() -> None:
        try:
            with path.open("rb") as f:
                while f.read(16 * 1024 * 1024):
                    pass
        except OSError:
            pass

    threading.Thread(target=_run, name="picolm-prewarm", daemon=True).start()


def _effective_batch_cache_path() -> Optional[str]:
    """Separate KV file from single-step cache (different prompt prefixes)."""
    if _env_truthy(os.environ.get("PICOLM_NO_CACHE")):
        return None
    explicit = (os.environ.get("PICOLM_BATCH_CACHE") or "").strip()
    if explicit:
        p = Path(explicit)
        p.parent.mkdir(parents=True, exist_ok=True)
        return str(p.resolve())
    if not _env_truthy(os.environ.get("PICOLM_USE_CACHE", "1")):
        return None
    p = Path("mcp/auto_test/out/picolm/kv_batch.kvc")
    p.parent.mkdir(parents=True, exist_ok=True)
    return str(p.resolve())


def _effective_cache_path() -> Optional[str]:
    """
    Default --cache path so repeated calls can skip shared prompt-prefix prefill (PicoLM --cache).
    Set PICOLM_NO_CACHE=1 to omit --cache. Set PICOLM_CACHE=/path to override file location.
    """
    if _env_truthy(os.environ.get("PICOLM_NO_CACHE")):
        return None
    explicit = (os.environ.get("PICOLM_CACHE") or "").strip()
    if explicit:
        p = Path(explicit)
        p.parent.mkdir(parents=True, exist_ok=True)
        return str(p.resolve())
    if not _env_truthy(os.environ.get("PICOLM_USE_CACHE", "1")):
        return None
    p = Path("mcp/auto_test/out/picolm/kv_cache.kvc")
    p.parent.mkdir(parents=True, exist_ok=True)
    return str(p.resolve())


def _use_json_flag() -> bool:
    """Automation defaults to JSON unless PICOLM_FORCE_JSON=0 and PICOLM_JSON=0."""
    force_raw = os.environ.get("PICOLM_FORCE_JSON")
    force = True if force_raw is None or not force_raw.strip() else _env_truthy(force_raw)
    if force:
        return True
    v = os.environ.get("PICOLM_JSON")
    if v is None or not v.strip():
        return True
    return _env_truthy(v)


def _picolm_temperature() -> str:
    return (os.environ.get("PICOLM_TEMP") or "0").strip() or "0"


def _format_picolm_prompt(raw: str, model: str) -> str:
    """
    TinyLlama chat models expect ChatML-style turns (picolm docs).
    PICOLM_CHATML: auto | on | off  (default auto → on if model path looks like chat/tinyllama)
    """
    mode = (os.environ.get("PICOLM_CHATML") or "auto").strip().lower()
    if mode in ("0", "false", "no", "off", "raw"):
        return raw
    use_chatml = mode in ("1", "true", "yes", "on", "chatml")
    if mode == "auto":
        m = model.lower()
        use_chatml = "tinyllama" in m or "-chat-" in m or m.endswith("chat.gguf") or "/chat" in m
    if not use_chatml:
        return raw
    return "<|user|>\n" + raw.strip() + "\n</s>\n<|assistant|>\n"


def _build_compact_prompt(step: dict[str, Any], page_url: str, page_text: str, *, max_page_chars: int) -> str:
    """
    Short prompt tuned for tiny local models to reduce prefill and keep JSON adherence.
    """
    text = (page_text or "").strip()
    if len(text) > max_page_chars:
        text = text[:max_page_chars]
    payload = {
        "step": {
            "element": step.get("element"),
            "check_item": step.get("check_item"),
            "expected": step.get("expected"),
        },
        "page": {"url": page_url, "text": text},
    }
    sample = (
        '{"action":"assert_visible","locator":{"kind":"role","role":"link","name":"ログイン"}}'
    )
    return (
        "Return exactly ONE JSON object only.\n"
        "Allowed action: assert_visible|assert_fillable|fill|click|assert_url_contains.\n"
        "Required keys: action, locator. Optional: locators, value, url_contains.\n"
        "No explanation. No markdown. Do not echo input. Output one-line minified JSON.\n"
        f"Input={json.dumps(payload, ensure_ascii=False)}\n"
        f"Example={sample}"
    )


def _normalize_picolm_text_for_json(text: str) -> str:
    """
    PicoLM can emit SentencePiece visible markers (e.g. U+2581 '▁') in --json mode.
    Strip those artifacts before JSON parsing.
    """
    if not text:
        return text
    s = text.replace("\ufeff", "")
    # Remove tokenizer-visible whitespace markers that break JSON parsing.
    s = s.replace("▁", " ")
    # Normalize odd spacing around punctuation after marker cleanup.
    s = re.sub(r"[ \t]+\n", "\n", s)
    s = re.sub(r"\n[ \t]+", "\n", s)
    return s.strip()


def _heuristic_decision_from_text(text: str) -> Optional[AiDecision]:
    """
    Recover minimal decision from malformed/truncated PicoLM output.
    """
    if not text:
        return None
    action_m = re.search(r'"action"\s*:\s*"([^"]+)"', text)
    action = action_m.group(1).strip() if action_m else ""
    if action not in {"assert_visible", "assert_fillable", "fill", "click", "assert_url_contains"}:
        return None

    kind_m = re.search(r'"kind"\s*:\s*"([^"]+)"', text)
    role_m = re.search(r'"role"\s*:\s*"([^"]+)"', text)
    name_m = re.search(r'"name"\s*:\s*"([^"]*)"', text)
    label_m = re.search(r'"text"\s*:\s*"([^"]*)"', text)
    selector_m = re.search(r'"selector"\s*:\s*"([^"]+)"', text)
    value_m = re.search(r'"value"\s*:\s*"([^"]*)"', text)
    url_m = re.search(r'"url_contains"\s*:\s*"([^"]+)"', text)

    locator: dict[str, Any]
    if selector_m:
        locator = {"kind": "css", "selector": selector_m.group(1)}
    elif kind_m and kind_m.group(1) == "role" and role_m:
        locator = {"kind": "role", "role": role_m.group(1)}
        if name_m:
            locator["name"] = name_m.group(1)
    elif label_m:
        locator = {"kind": "text", "text": label_m.group(1), "exact": False}
    else:
        return None

    return AiDecision(
        action=action,
        locator=locator,
        locators=[locator],
        value=value_m.group(1) if value_m else None,
        url_contains=url_m.group(1) if url_m else None,
        input_tokens=None,
        output_tokens=None,
        input_tokens_estimate=None,
        output_tokens_estimate=None,
    )


def _build_picolm_argv(
    *,
    exe: str,
    model: str,
    prompt_text: str,
    n: int,
    j: int,
    temp: str,
    use_json: bool,
    extra: list[str],
    cache_path: Optional[str],
) -> list[str]:
    """
    PicoLM: picolm <model.gguf> [options]
    Generation: -p -n -t -k (top-p) -s (seed) -c (context) -j (threads)
    Advanced: --json, --cache <file>
    """
    cmd: list[str] = [exe, model, *extra]
    if cache_path:
        cmd.extend(["--cache", cache_path])
    if use_json:
        cmd.append("--json")
    cmd.extend(["-t", temp])
    top_p = (os.environ.get("PICOLM_TOP_P") or "").strip()
    if top_p:
        cmd.extend(["-k", top_p])
    seed = (os.environ.get("PICOLM_SEED") or "").strip()
    if seed:
        cmd.extend(["-s", seed])
    ctx = (os.environ.get("PICOLM_CONTEXT") or "").strip()
    if ctx:
        cmd.extend(["-c", ctx])
    cmd.extend(["-n", str(n), "-j", str(j), "-p", prompt_text])
    return cmd


def _picolm_exec_raw(
    *,
    prompt_text: str,
    n_tokens: int,
    verbose: Optional[bool],
    cache_path: Optional[str],
    label: str,
) -> str:
    """Run one PicoLM subprocess; return stdout (trimmed)."""
    exe = (os.environ.get("PICOLM_EXE") or "").strip()
    model = (os.environ.get("PICOLM_MODEL") or "").strip()
    if not exe or not model:
        raise RuntimeError("PICOLM_EXE and PICOLM_MODEL must be set in mcp/.env for picolm provider")

    j = int(os.environ.get("PICOLM_J", "4"))
    cwd = (os.environ.get("PICOLM_CWD") or "").strip() or None
    timeout_s = int(os.environ.get("PICOLM_TIMEOUT_SEC", "300"))
    temp = _picolm_temperature()
    extra = _extra_args_from_env()
    use_json = _use_json_flag()

    n = max(16, int(n_tokens))
    cmd = _build_picolm_argv(
        exe=exe,
        model=model,
        prompt_text=prompt_text,
        n=n,
        j=j,
        temp=temp,
        use_json=use_json,
        extra=extra,
        cache_path=cache_path,
    )

    if verbose is None:
        verbose = _env_truthy(os.environ.get("PICOLM_VERBOSE"))

    t0 = time.perf_counter()
    if verbose:
        print(
            f"[picolm:{label}] {exe!r} {model!r} | --json={use_json} --cache={cache_path!r} "
            f"-t {temp} -n {n} -j {j} | prompt_chars={len(prompt_text)}",
            flush=True,
        )
        print(f"[picolm:{label}] --- subprocess stderr (live) below ---", flush=True)

    proc: subprocess.CompletedProcess[str] | None = None
    try:
        proc = subprocess.run(
            cmd,
            stdout=subprocess.PIPE,
            stderr=None if verbose else subprocess.PIPE,
            text=True,
            encoding="utf-8",
            errors="replace",
            cwd=cwd,
            timeout=timeout_s,
            shell=False,
        )
    except subprocess.TimeoutExpired as e:
        raise RuntimeError(f"picolm timed out after {timeout_s}s") from e
    except FileNotFoundError as e:
        raise RuntimeError(f"picolm executable not found: {exe}") from e
    finally:
        if verbose:
            print(f"[picolm:{label}] --- end subprocess stderr ---", flush=True)

    assert proc is not None
    out = (proc.stdout or "").strip()
    err = (proc.stderr or "").strip()
    if proc.returncode != 0:
        raise RuntimeError(f"picolm exit {proc.returncode}: {err or out[:500]}")

    elapsed = time.perf_counter() - t0
    if verbose:
        print(
            f"[picolm:{label}] exit={proc.returncode} elapsed_s={elapsed:.2f} stdout_chars={len(out)}",
            flush=True,
        )
        preview = out[:500] + ("…" if len(out) > 500 else "")
        print(f"[picolm:{label}] stdout preview: {preview!r}", flush=True)

    combined = out if out else err
    if not combined:
        raise RuntimeError("picolm returned empty stdout/stderr")
    return combined


def _build_batch_user_prompt(
    *,
    items: list[tuple[str, dict[str, Any]]],
    page_url: str,
    page_text: str,
    max_page_chars: int,
) -> tuple[str, str]:
    """Returns (full user text before ChatML, compact meta string for token estimates)."""
    text = (page_text or "").strip()
    if len(text) > max_page_chars:
        text = text[:max_page_chars]
    page_obj = {"url": page_url, "text": text}
    rows = []
    for sid, step in items:
        rows.append(
            {
                "id": sid,
                "element": step.get("element"),
                "check_item": step.get("check_item"),
                "expected": step.get("expected"),
            }
        )
    instr = (
        "Return exactly ONE JSON object with key results (array). Same length and order as inputs.\n"
        'Each element: {"id":"<same as input>","action":"...","locator":{...} '
        'optional "locators","value","url_contains".\n'
        "Allowed action: assert_visible|assert_fillable|fill|click|assert_url_contains.\n"
        "One-line minified JSON only. No markdown.\n"
        f"Page={json.dumps(page_obj, ensure_ascii=False)}\n"
        f"Steps={json.dumps(rows, ensure_ascii=False)}"
    )
    meta = json.dumps({"page": page_url, "n": len(rows)}, ensure_ascii=False)
    return instr, meta


def _decision_from_batch_item(item: dict[str, Any]) -> Optional[AiDecision]:
    if not isinstance(item, dict) or "action" not in item:
        return None
    raw_locs = item.get("locators")
    locators: Optional[list[dict[str, Any]]] = None
    if isinstance(raw_locs, list):
        locators = [dict(x) for x in raw_locs if isinstance(x, dict)]
    elif isinstance(raw_locs, dict):
        # Some models return a single object for locators rather than an array.
        locators = [dict(raw_locs)]

    loc = item.get("locator")
    if not isinstance(loc, dict):
        # If primary locator is missing but locators exist, use the first as primary.
        if locators:
            loc = dict(locators[0])
        else:
            return None
    return AiDecision(
        action=str(item["action"]),
        locator=dict(loc),
        locators=locators,
        value=item.get("value") if isinstance(item.get("value"), str) else None,
        url_contains=item.get("url_contains") if isinstance(item.get("url_contains"), str) else None,
        input_tokens=None,
        output_tokens=None,
        input_tokens_estimate=max(1, len(json.dumps(item, ensure_ascii=False)) // 4),
        output_tokens_estimate=None,
    )


def _parse_batch_output(stdout: str, *, expected_ids: list[str], verbose: bool) -> dict[str, AiDecision]:
    norm = _normalize_picolm_text_for_json(stdout)
    # llama-server (and some models) may wrap output with <think>...</think> even when we request JSON.
    # Strip that wrapper and try to recover either an object or a list payload.
    norm = re.sub(r"<think>[\s\S]*?</think>", "", norm, flags=re.IGNORECASE).strip()
    obj: Any = None
    try:
        obj = json.loads(norm)
    except Exception:
        # If the output is a raw JSON array but we have leading junk, recover by slicing [..].
        ia = norm.find("[")
        ja = norm.rfind("]")
        if ia != -1 and ja > ia:
            try:
                obj = json.loads(norm[ia : ja + 1])
            except Exception:
                obj = None
        i = norm.find("{")
        j = norm.rfind("}")
        if i != -1 and j > i:
            try:
                obj = json.loads(norm[i : j + 1])
            except Exception:
                obj = None
    arr: Optional[list] = None
    if isinstance(obj, dict):
        arr = obj.get("results")
        if arr is None:
            arr = obj.get("decisions")
    elif isinstance(obj, list):
        arr = obj
    out: dict[str, AiDecision] = {}
    if not isinstance(arr, list):
        if verbose:
            print("[picolm:batch] parse: no results array", flush=True)
        return out
    seen: set[str] = set()
    for item in arr:
        if not isinstance(item, dict):
            continue
        sid = item.get("id")
        if sid is None:
            continue
        sid_s = str(sid)
        d = _decision_from_batch_item(item)
        if d is not None and sid_s in expected_ids and sid_s not in seen:
            out[sid_s] = d
            seen.add(sid_s)
    if verbose and len(out) < len(expected_ids):
        print(
            f"[picolm:batch] got {len(out)}/{len(expected_ids)} decisions; missing will use per-step fallback",
            flush=True,
        )
    return out


def interpret_steps_batch_with_picolm(
    *,
    items: list[tuple[str, dict[str, Any]]],
    page_url: str,
    page_text: str,
    verbose: Optional[bool] = None,
) -> dict[str, AiDecision]:
    """
    One PicoLM process for several steps on the same page (reduces model reload vs per-step calls).

    PICOLM_BATCH_SIZE chunks are used by the caller. PICOLM_BATCH_MAX_N caps generation tokens.
    """
    if not items:
        return {}
    model = (os.environ.get("PICOLM_MODEL") or "").strip()
    if not model:
        raise RuntimeError("PICOLM_MODEL must be set")

    per = int(os.environ.get("PICOLM_N", "256"))
    max_n = int((os.environ.get("PICOLM_BATCH_MAX_N") or "512").strip() or "512")
    n_tokens = min(max_n, max(per * len(items), per * 2))

    max_page = int((os.environ.get("PICOLM_MAX_PAGE_CHARS") or "900").strip() or "900")
    user_core, meta = _build_batch_user_prompt(
        items=items,
        page_url=page_url,
        page_text=page_text,
        max_page_chars=max(120, max_page),
    )
    raw_user = user_core + (
        "\n\nReply rules: Output only minified JSON object with key results (array). "
        "Same step count and order as Steps. Include id on every element."
    )
    prompt_text = _format_picolm_prompt(raw_user, model)
    cache_path = _effective_batch_cache_path()

    stdout = _picolm_exec_raw(
        prompt_text=prompt_text,
        n_tokens=n_tokens,
        verbose=verbose,
        cache_path=cache_path,
        label="batch",
    )
    ids = [sid for sid, _ in items]
    return _parse_batch_output(stdout, expected_ids=ids, verbose=bool(verbose))


def interpret_step_with_picolm(
    *,
    step: dict[str, Any],
    page_url: str,
    page_text: str,
    verbose: Optional[bool] = None,
) -> AiDecision:
    """
    Run PicoLM: picolm <model.gguf> [options] (see upstream --help).

    The upstream CLI loads the model, generates once, then exits — there is no built-in daemon to
    keep weights resident between our subprocess calls. Use PICOLM_PREWARM (OS page cache) and
    default PICOLM_USE_CACHE/--cache (shared prompt-prefix prefill skip) to reduce repeat cost.
    For many steps on one page, use interpret_steps_batch_with_picolm (see PICOLM_BATCH).

    mcp/.env ↔ flags: PICOLM_N (-n), PICOLM_J (-j), PICOLM_TEMP (-t), PICOLM_TOP_P (-k),
    PICOLM_SEED (-s), PICOLM_CONTEXT (-c), PICOLM_CACHE / PICOLM_USE_CACHE / PICOLM_NO_CACHE,
    PICOLM_PREWARM, PICOLM_JSON (--json), PICOLM_CHATML, PICOLM_EXE, PICOLM_MODEL, PICOLM_CWD,
    PICOLM_VERBOSE, PICOLM_EXTRA_ARGS, PICOLM_TIMEOUT_SEC, PICOLM_MAX_PAGE_CHARS.
    """
    model = (os.environ.get("PICOLM_MODEL") or "").strip()
    if not model:
        raise RuntimeError("PICOLM_MODEL must be set in mcp/.env for picolm provider")

    n = int(os.environ.get("PICOLM_N", "256"))

    if verbose is None:
        verbose = _env_truthy(os.environ.get("PICOLM_VERBOSE"))

    max_page = int((os.environ.get("PICOLM_MAX_PAGE_CHARS") or "900").strip() or "900")
    prompt_core = _build_compact_prompt(step, page_url, page_text, max_page_chars=max(120, max_page))
    raw_user = prompt_core + _PICOLM_OUTPUT_RULES
    prompt_text = _format_picolm_prompt(raw_user, model)
    cache_path = _effective_cache_path()

    if verbose:
        print(
            f"[picolm] After '---', PicoLM often prints nothing until done: JSON grammar + "
            f"~{n} max tokens on CPU can take many minutes (not frozen). Lower PICOLM_N in mcp/.env to shorten.",
            flush=True,
        )

    combined = _picolm_exec_raw(
        prompt_text=prompt_text,
        n_tokens=n,
        verbose=verbose,
        cache_path=cache_path,
        label="step",
    )

    normalized = _normalize_picolm_text_for_json(combined)
    try:
        return parse_decision_from_model_text(normalized, prompt_text=prompt_core)
    except Exception:
        fallback = _heuristic_decision_from_text(normalized)
        if fallback is not None:
            if verbose:
                print("[picolm] fallback parser used (malformed JSON recovered)", flush=True)
            return fallback
        raise
