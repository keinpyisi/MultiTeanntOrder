"""
Local inference via llama.cpp: `llama-cli` (subprocess) or `llama-server` (HTTP, optional SSE streaming).

- **CLI / WSL**: one process per call; cold GGUF load each time unless OS cache helps.
- **Server**: set `LLAMA_CPP_SERVER_URL` (e.g. http://127.0.0.1:8999). Model stays loaded; default
  `LLAMA_CPP_SERVER_STREAM=1` streams tokens and prints chunks when verbose (see run_ui_smoke).

Set LLM_PROVIDER=llamacpp with --ai-bedrock, or use --ai-llamacpp (see run_ui_smoke).

WSL: set LLAMA_CPP_WSL=1 and use Linux paths for LLAMA_CPP_CLI / LLAMA_CPP_MODEL (e.g. /mnt/d/... for files on D:).
Server URL is typically on localhost; start `llama-server` in WSL and expose the port to Windows if needed.
"""
from __future__ import annotations

import json
import os
import re
import shlex
import subprocess
import threading
import time
import urllib.error
import urllib.request
from pathlib import Path
from typing import Any, Optional

from mcp.auto_test.ai_common import AiDecision, parse_decision_from_model_text
from mcp.auto_test.ai_picolm import (
    _PICOLM_OUTPUT_RULES,
    _build_batch_user_prompt,
    _build_compact_prompt,
    _heuristic_decision_from_text,
    _normalize_picolm_text_for_json,
    _parse_batch_output,
)

_PREWARM_LOCK = threading.Lock()
_PREWARM_STARTED = False


def _env_truthy(raw: Optional[str]) -> bool:
    if raw is None:
        return False
    return raw.strip().lower() in ("1", "true", "yes", "on", "y")


def _extra_args_from_env() -> list[str]:
    raw = (os.environ.get("LLAMA_CPP_EXTRA_ARGS") or "").strip()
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


def _llamacpp_server_base_url() -> Optional[str]:
    u = (os.environ.get("LLAMA_CPP_SERVER_URL") or "").strip().rstrip("/")
    return u or None


def _llamacpp_custom_chat_url() -> Optional[str]:
    """Optional full URL for non-llama custom chat API (e.g. Dify /api/chat-messages)."""
    u = (os.environ.get("LLAMA_CPP_CUSTOM_CHAT_URL") or "").strip()
    return u or None


def _llamacpp_wsl_enabled() -> bool:
    """True when llama-cli is a Linux binary run via Windows `wsl -e` (e.g. built in WSL)."""
    return _env_truthy(os.environ.get("LLAMA_CPP_WSL"))


def _wsl_launcher_exe() -> str:
    return (os.environ.get("LLAMA_CPP_WSL_LAUNCHER") or "wsl").strip() or "wsl"


def _wsl_wrap_argv(inner: list[str]) -> list[str]:
    """Prefix: wsl [-d distro] [--cd linux_cwd] -e <inner...>"""
    out: list[str] = [_wsl_launcher_exe()]
    distro = (os.environ.get("LLAMA_CPP_WSL_DISTRO") or "").strip()
    if distro:
        out.extend(["-d", distro])
    wsl_cwd = (os.environ.get("LLAMA_CPP_WSL_CWD") or "").strip()
    if wsl_cwd:
        out.extend(["--cd", wsl_cwd])
    out.append("-e")
    out.extend(inner)
    return out


def schedule_llamacpp_prewarm_once() -> None:
    """Optional OS page-cache warm for the .gguf (same idea as PicoLM prewarm)."""
    global _PREWARM_STARTED
    if not _env_truthy(os.environ.get("LLAMA_CPP_PREWARM", "1")):
        return
    with _PREWARM_LOCK:
        if _PREWARM_STARTED:
            return
        _PREWARM_STARTED = True
    if _llamacpp_server_base_url():
        return
    model = (os.environ.get("LLAMA_CPP_MODEL") or "").strip()
    if _llamacpp_wsl_enabled() and model.startswith("/"):
        # GGUF is only visible inside Linux; Windows Python cannot mmap it by path.
        return
    cwd = (os.environ.get("LLAMA_CPP_CWD") or "").strip() or None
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

    threading.Thread(target=_run, name="llamacpp-prewarm", daemon=True).start()


def _verbose_effective(verbose: Optional[bool]) -> bool:
    if verbose is not None:
        return bool(verbose)
    if _env_truthy(os.environ.get("LLAMA_CPP_VERBOSE")):
        return True
    return _env_truthy(os.environ.get("PICOLM_VERBOSE"))


def _format_prompt_for_chat(raw: str, model: str) -> str:
    """
    LLAMA_CPP_CHAT_WRAPPER: none | qwen | chatml
    Default qwen if model path mentions qwen (Qwen2/3 instruct GGUF).
    """
    mode = (os.environ.get("LLAMA_CPP_CHAT_WRAPPER") or "").strip().lower()
    if mode in ("none", "raw", "0", "off"):
        return raw
    mlow = model.lower()
    if not mode or mode == "auto":
        if "qwen" in mlow:
            mode = "qwen"
        elif "tinyllama" in mlow or "-chat-" in mlow:
            mode = "chatml"
        else:
            return raw
    s = raw.strip()
    if mode == "qwen":
        return (
            "<|im_start|>user\n"
            + s
            + "\n<|im_end|>\n<|im_start|>assistant\n"
        )
    if mode == "chatml":
        return "<|user|>\n" + s + "\n</s>\n<|assistant|>\n"
    return raw


def _build_llamacpp_inner_argv(
    *,
    exe: str,
    model: str,
    prompt_text: str,
    n: int,
    threads: int,
    temp: str,
    extra: list[str],
) -> list[str]:
    """Argv for llama-cli itself (no `wsl` prefix). exe/model are paths as seen by that binary."""
    cmd: list[str] = [exe, "-m", model, "-p", prompt_text, "-n", str(max(1, n)), "-t", str(max(1, threads))]
    if temp.strip():
        cmd.extend(["--temp", temp.strip()])
    ngl = (os.environ.get("LLAMA_CPP_NGL") or "").strip()
    if ngl:
        cmd.extend(["-ngl", ngl])
    cmd.extend(extra)
    return cmd


def build_llamacpp_subprocess_argv(
    *,
    prompt_text: str,
    n_tokens: int,
    extra: Optional[list[str]] = None,
) -> tuple[list[str], Optional[str]]:
    """
    Full argv for subprocess.run and Windows cwd (None when using WSL).

    Used by tests; mirrors _llamacpp_exec_raw command building.
    """
    if _llamacpp_server_base_url():
        raise RuntimeError(
            "LLAMA_CPP_SERVER_URL is set (llama-server HTTP). Unset it for llama-cli subprocess tests, "
            "or run test_llamacpp.py --binary-only (it uses the server when this URL is set)."
        )
    exe = (os.environ.get("LLAMA_CPP_CLI") or "").strip()
    model = (os.environ.get("LLAMA_CPP_MODEL") or "").strip()
    if not exe or not model:
        raise RuntimeError("LLAMA_CPP_CLI and LLAMA_CPP_MODEL must be set")
    threads = int((os.environ.get("LLAMA_CPP_THREADS") or os.environ.get("LLAMA_CPP_J") or "8").strip() or "8")
    temp = (os.environ.get("LLAMA_CPP_TEMP") or "0").strip() or "0"
    ex = list(extra) if extra is not None else _extra_args_from_env()
    n = max(16, int(n_tokens))
    inner = _build_llamacpp_inner_argv(
        exe=exe,
        model=model,
        prompt_text=prompt_text,
        n=n,
        threads=threads,
        temp=temp,
        extra=ex,
    )
    if _llamacpp_wsl_enabled():
        return _wsl_wrap_argv(inner), None
    cwd = (os.environ.get("LLAMA_CPP_CWD") or "").strip() or None
    return inner, cwd


def _llamacpp_server_completion_path() -> str:
    p = (os.environ.get("LLAMA_CPP_SERVER_COMPLETION_PATH") or "/completion").strip() or "/completion"
    return p if p.startswith("/") else f"/{p}"


def _llamacpp_server_use_oai_chat() -> bool:
    """
    Prefer OpenAI-compatible /v1/chat/completions by default.

    This endpoint supports `reasoning_format` and `chat_template_kwargs` more consistently for chat models
    (e.g. Qwen3) than /completion.
    """
    raw = (os.environ.get("LLAMA_CPP_SERVER_OAI_CHAT") or "").strip()
    if raw:
        return _env_truthy(raw)
    return True


def _llamacpp_server_oai_chat_path() -> str:
    p = (os.environ.get("LLAMA_CPP_SERVER_OAI_CHAT_PATH") or "/v1/chat/completions").strip() or "/v1/chat/completions"
    return p if p.startswith("/") else f"/{p}"


def _json_env_dict(name: str) -> dict[str, Any]:
    raw = (os.environ.get(name) or "").strip()
    if not raw:
        return {}
    try:
        obj = json.loads(raw)
        return obj if isinstance(obj, dict) else {}
    except json.JSONDecodeError:
        return {}


def _json_env_list(name: str) -> list[Any]:
    raw = (os.environ.get(name) or "").strip()
    if not raw:
        return []
    try:
        obj = json.loads(raw)
        return obj if isinstance(obj, list) else []
    except json.JSONDecodeError:
        return []


def _llamacpp_server_read_sse(resp: Any, *, verbose: bool) -> str:
    """Accumulate `content` from llama-server POST /completion SSE lines (`data: {...}`)."""
    parts: list[str] = []
    while True:
        raw = resp.readline()
        if not raw:
            break
        line = raw.decode("utf-8", errors="replace").rstrip("\r\n")
        if not line or line.startswith(":"):
            continue
        if not line.startswith("data:"):
            continue
        data = line[5:].strip()
        if data == "[DONE]":
            break
        try:
            obj = json.loads(data)
        except json.JSONDecodeError:
            continue
        if not isinstance(obj, dict):
            continue
        err = obj.get("error")
        if err is not None:
            raise RuntimeError(f"llama-server stream error: {err!r}")
        ch = obj.get("content")
        if isinstance(ch, str) and ch:
            parts.append(ch)
            if verbose:
                print(ch, end="", flush=True)
        if obj.get("stop") is True:
            break
    return "".join(parts).strip()


def _llamacpp_server_read_sse_oai_chat(resp: Any, *, verbose: bool) -> str:
    """
    Accumulate assistant content from llama-server OpenAI-compatible SSE stream.

    Expected events: data: {"choices":[{"delta":{"content":"..."}, ...}]}
    Terminator: data: [DONE]
    """
    parts: list[str] = []
    while True:
        raw = resp.readline()
        if not raw:
            break
        line = raw.decode("utf-8", errors="replace").rstrip("\r\n")
        if not line or line.startswith(":"):
            continue
        if not line.startswith("data:"):
            continue
        data = line[5:].strip()
        if data == "[DONE]":
            break
        try:
            obj = json.loads(data)
        except json.JSONDecodeError:
            continue
        if not isinstance(obj, dict):
            continue
        err = obj.get("error")
        if err is not None:
            raise RuntimeError(f"llama-server stream error: {err!r}")
        choices = obj.get("choices")
        if not isinstance(choices, list) or not choices:
            continue
        c0 = choices[0]
        if not isinstance(c0, dict):
            continue
        delta = c0.get("delta")
        if isinstance(delta, dict):
            ch = delta.get("content")
            if isinstance(ch, str) and ch:
                parts.append(ch)
                if verbose:
                    print(ch, end="", flush=True)
    return "".join(parts).strip()


def _custom_chat_read_sse(resp: Any, *, verbose: bool) -> str:
    """
    Accumulate streaming chunks from custom chat APIs (e.g. Dify /api/chat-messages).

    Expected SSE shape: data: {"event":"message", "answer":"..."} with [DONE] terminator optional.
    """
    parts: list[str] = []
    while True:
        raw = resp.readline()
        if not raw:
            break
        line = raw.decode("utf-8", errors="replace").rstrip("\r\n")
        if not line or line.startswith(":"):
            continue
        if not line.startswith("data:"):
            continue
        data = line[5:].strip()
        if data == "[DONE]":
            break
        try:
            obj = json.loads(data)
        except json.JSONDecodeError:
            continue
        if not isinstance(obj, dict):
            continue
        if str(obj.get("event") or "").lower() == "error":
            raise RuntimeError(f"custom-chat stream error: {obj!r}")
        # Dify-compatible streaming chunk
        chunk = obj.get("answer")
        if isinstance(chunk, str) and chunk:
            parts.append(chunk)
            if verbose:
                print(chunk, end="", flush=True)
    return "".join(parts).strip()


def _llamacpp_server_exec_raw(
    *,
    prompt_text: str,
    n_tokens: int,
    verbose: Optional[bool],
    label: str,
) -> str:
    base = _llamacpp_server_base_url()
    timeout_s = int((os.environ.get("LLAMA_CPP_TIMEOUT_SEC") or "600").strip() or "600")
    n_pred = max(1, int(n_tokens))
    try:
        temp = float((os.environ.get("LLAMA_CPP_TEMP") or "0").strip() or "0")
    except ValueError:
        temp = 0.0
    stream = _env_truthy(os.environ.get("LLAMA_CPP_SERVER_STREAM", "1"))
    top_p_raw = (os.environ.get("LLAMA_CPP_TOP_P") or "").strip()
    # Keep raw text in `content` / stream chunks; do not split reasoning into a separate field (server-side).
    reasoning_fmt = (os.environ.get("LLAMA_CPP_REASONING_FORMAT") or "none").strip() or "none"
    cache_prompt = not _env_truthy(os.environ.get("LLAMA_CPP_SERVER_NO_CACHE"))
    # Stable slot id enables KV prompt caching across sequential calls (default slot 0).
    try:
        slot_id = int((os.environ.get("LLAMA_CPP_SERVER_SLOT_ID") or "0").strip() or "0")
    except ValueError:
        slot_id = 0
    try:
        n_cache_reuse = int((os.environ.get("LLAMA_CPP_SERVER_N_CACHE_REUSE") or "0").strip() or "0")
    except ValueError:
        n_cache_reuse = 0
    payload: dict[str, Any] = {
        "prompt": prompt_text,
        "n_predict": n_pred,
        "temperature": temp,
        "stream": stream,
        "reasoning_format": reasoning_fmt,
        "cache_prompt": bool(cache_prompt),
        "id_slot": int(slot_id),
    }
    if n_cache_reuse > 0:
        payload["n_cache_reuse"] = int(n_cache_reuse)
    if top_p_raw:
        try:
            payload["top_p"] = float(top_p_raw)
        except ValueError:
            pass
    raw_ctk = (os.environ.get("LLAMA_CPP_SERVER_CHAT_TEMPLATE_KWARGS") or "").strip()
    if raw_ctk:
        try:
            ctk = json.loads(raw_ctk)
            if isinstance(ctk, dict) and ctk:
                payload["chat_template_kwargs"] = ctk
        except json.JSONDecodeError:
            pass
    elif not _env_truthy(os.environ.get("LLAMA_CPP_SERVER_ENABLE_THINKING")):
        # Qwen3 etc.: avoid long `</redacted_thinking>` preambles that eat n_predict before JSON.
        payload["chat_template_kwargs"] = {"enable_thinking": False}

    custom_url = _llamacpp_custom_chat_url()
    use_oai = _llamacpp_server_use_oai_chat()
    mode = "completion"
    if custom_url:
        mode = "custom-chat"
        custom_payload: dict[str, Any] = {
            "query": prompt_text,
            "response_mode": "streaming" if stream else "blocking",
            "inputs": _json_env_dict("LLAMA_CPP_CUSTOM_INPUTS_JSON"),
            "files": _json_env_list("LLAMA_CPP_CUSTOM_FILES_JSON"),
        }
        cid = (os.environ.get("LLAMA_CPP_CUSTOM_CONVERSATION_ID") or "").strip()
        pid = (os.environ.get("LLAMA_CPP_CUSTOM_PARENT_MESSAGE_ID") or "").strip()
        user = (os.environ.get("LLAMA_CPP_CUSTOM_USER") or "").strip()
        if cid:
            custom_payload["conversation_id"] = cid
        if pid:
            custom_payload["parent_message_id"] = pid
        if user:
            custom_payload["user"] = user
        extra = _json_env_dict("LLAMA_CPP_CUSTOM_EXTRA_JSON")
        if extra:
            custom_payload.update(extra)
        body = json.dumps(custom_payload, ensure_ascii=False).encode("utf-8")
        url = custom_url
    elif use_oai:
        # OpenAI-compatible chat endpoint usually respects reasoning/thinking controls better for chat models.
        mode = "oai-chat"
        assert base
        oai_payload: dict[str, Any] = {
            "messages": [{"role": "user", "content": prompt_text}],
            "stream": stream,
            "reasoning_format": reasoning_fmt,
            "max_tokens": n_pred,
            "cache_prompt": bool(cache_prompt),
            "id_slot": int(slot_id),
        }
        # Stronger JSON steering for batch/step parsing reliability.
        if not _env_truthy(os.environ.get("LLAMA_CPP_OAI_DISABLE_JSON_RESPONSE_FORMAT")):
            oai_payload["response_format"] = {"type": "json_object"}
        if "chat_template_kwargs" in payload:
            oai_payload["chat_template_kwargs"] = payload["chat_template_kwargs"]
        if "top_p" in payload:
            oai_payload["top_p"] = payload["top_p"]
        if n_cache_reuse > 0:
            oai_payload["n_cache_reuse"] = int(n_cache_reuse)
        body = json.dumps(oai_payload, ensure_ascii=False).encode("utf-8")
        path = _llamacpp_server_oai_chat_path()
        url = f"{base}{path}"
    else:
        mode = "completion"
        assert base
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        path = _llamacpp_server_completion_path()
        url = f"{base}{path}"
    headers: dict[str, str] = {"Content-Type": "application/json"}
    if stream:
        headers["Accept"] = "text/event-stream"
    else:
        headers["Accept"] = "application/json"
    key = (os.environ.get("LLAMA_CPP_SERVER_API_KEY") or "").strip()
    if key:
        headers["Authorization"] = f"Bearer {key}"
    req = urllib.request.Request(url, data=body, method="POST", headers=headers)
    vb = _verbose_effective(verbose)
    t0 = time.perf_counter()
    if vb:
        print(
            f"[llamacpp-server:{label}] POST {url} mode={mode} stream={stream} n_predict={n_pred} temp={temp} "
            f"reasoning_format={reasoning_fmt!r} prompt_chars={len(prompt_text)}",
            flush=True,
        )
    # Do not use system HTTP_PROXY for localhost (corporate Squid often returns 503 HTML).
    _opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
    try:
        with _opener.open(req, timeout=timeout_s) as resp:
            if stream:
                if custom_url:
                    text_out = _custom_chat_read_sse(resp, verbose=vb)
                else:
                    text_out = _llamacpp_server_read_sse_oai_chat(resp, verbose=vb) if use_oai else _llamacpp_server_read_sse(resp, verbose=vb)
            else:
                raw = resp.read().decode("utf-8", errors="replace")
                obj = json.loads(raw)
                if isinstance(obj, dict) and obj.get("error") is not None:
                    raise RuntimeError(json.dumps(obj.get("error"), ensure_ascii=False)[:800])
                if custom_url:
                    answer = obj.get("answer") if isinstance(obj, dict) else None
                    if not isinstance(answer, str):
                        raise RuntimeError(f"custom-chat: missing answer: {raw[:500]!r}")
                    text_out = answer.strip()
                elif use_oai:
                    choices = obj.get("choices") if isinstance(obj, dict) else None
                    msg = None
                    if isinstance(choices, list) and choices and isinstance(choices[0], dict):
                        msg = choices[0].get("message")
                    content = msg.get("content") if isinstance(msg, dict) else None
                    if not isinstance(content, str):
                        raise RuntimeError(f"llama-server(oai): missing message.content: {raw[:500]!r}")
                    text_out = content.strip()
                else:
                    content = obj.get("content") if isinstance(obj, dict) else None
                    if not isinstance(content, str):
                        raise RuntimeError(f"llama-server: missing content: {raw[:500]!r}")
                    text_out = content.strip()
    except urllib.error.HTTPError as e:
        err_body = e.read().decode("utf-8", errors="replace")[:800]
        raise RuntimeError(f"llama-server HTTP {e.code}: {err_body}") from e
    except urllib.error.URLError as e:
        raise RuntimeError(f"llama-server connection failed: {e}") from e
    elapsed = time.perf_counter() - t0
    if vb:
        lead = "\n" if stream and text_out and not text_out.endswith("\n") else ""
        print(
            f"{lead}[llamacpp-server:{label}] done elapsed_s={elapsed:.2f} out_chars={len(text_out)}",
            flush=True,
        )
    if not text_out:
        raise RuntimeError("llama-server returned empty completion")
    return text_out


def _llamacpp_exec_raw(
    *,
    prompt_text: str,
    n_tokens: int,
    verbose: Optional[bool],
    label: str,
) -> str:
    if _llamacpp_server_base_url():
        return _llamacpp_server_exec_raw(
            prompt_text=prompt_text,
            n_tokens=n_tokens,
            verbose=verbose,
            label=label,
        )
    exe = (os.environ.get("LLAMA_CPP_CLI") or "").strip()
    model = (os.environ.get("LLAMA_CPP_MODEL") or "").strip()
    if not exe or not model:
        raise RuntimeError("LLAMA_CPP_CLI and LLAMA_CPP_MODEL must be set in mcp/.env for llamacpp provider")

    threads = int((os.environ.get("LLAMA_CPP_THREADS") or os.environ.get("LLAMA_CPP_J") or "8").strip() or "8")
    use_wsl = _llamacpp_wsl_enabled()
    cwd = None if use_wsl else ((os.environ.get("LLAMA_CPP_CWD") or "").strip() or None)
    timeout_s = int((os.environ.get("LLAMA_CPP_TIMEOUT_SEC") or "600").strip() or "600")
    temp = (os.environ.get("LLAMA_CPP_TEMP") or "0").strip() or "0"
    extra = _extra_args_from_env()
    n = max(16, int(n_tokens))

    inner = _build_llamacpp_inner_argv(
        exe=exe,
        model=model,
        prompt_text=prompt_text,
        n=n,
        threads=threads,
        temp=temp,
        extra=extra,
    )
    cmd = _wsl_wrap_argv(inner) if use_wsl else inner
    vb = _verbose_effective(verbose)
    t0 = time.perf_counter()
    if vb:
        mode = "wsl+e" if use_wsl else "native"
        print(
            f"[llamacpp:{label}] mode={mode} inner={exe!r} -m {model!r} -n {n} -t {threads} --temp {temp} "
            f"| prompt_chars={len(prompt_text)}",
            flush=True,
        )
        if use_wsl:
            print(f"[llamacpp:{label}] full argv[0:8]={cmd[:8]!r} …", flush=True)
        print(f"[llamacpp:{label}] --- subprocess stderr (live) below ---", flush=True)

    proc: subprocess.CompletedProcess[str] | None = None
    try:
        proc = subprocess.run(
            cmd,
            stdout=subprocess.PIPE,
            stderr=None if vb else subprocess.PIPE,
            text=True,
            encoding="utf-8",
            errors="replace",
            cwd=cwd,
            timeout=timeout_s,
            shell=False,
        )
    except subprocess.TimeoutExpired as e:
        raise RuntimeError(f"llama-cli timed out after {timeout_s}s") from e
    except FileNotFoundError as e:
        hint = " (is wsl.exe on PATH?)" if use_wsl else ""
        raise RuntimeError(f"llama-cli / launcher not found: {cmd[0]!r}{hint}") from e
    finally:
        if vb:
            print(f"[llamacpp:{label}] --- end subprocess stderr ---", flush=True)

    assert proc is not None
    out = (proc.stdout or "").strip()
    err = (proc.stderr or "").strip()
    if proc.returncode != 0:
        raise RuntimeError(f"llama-cli exit {proc.returncode}: {err or out[:500]}")

    elapsed = time.perf_counter() - t0
    if vb:
        print(
            f"[llamacpp:{label}] exit={proc.returncode} elapsed_s={elapsed:.2f} stdout_chars={len(out)}",
            flush=True,
        )
        preview = out[:500] + ("…" if len(out) > 500 else "")
        print(f"[llamacpp:{label}] stdout preview: {preview!r}", flush=True)

    combined = out if out else err
    if not combined:
        raise RuntimeError("llama-cli returned empty stdout/stderr")
    return combined


def _strip_leading_prompt_echo(text: str, prompt: str) -> str:
    """If stdout starts with the prompt, drop it so JSON parse finds the model reply."""
    if not text or not prompt:
        return text
    p = prompt.strip()
    s = text.lstrip()
    if s.startswith(p):
        return s[len(p) :].lstrip()
    return text


def _llamacpp_model_for_template() -> str:
    """Path or hint string used only for chat wrapper heuristics (qwen / chatml)."""
    m = (os.environ.get("LLAMA_CPP_MODEL") or "").strip()
    if m:
        return m
    if _llamacpp_server_base_url():
        return (os.environ.get("LLAMA_CPP_SERVER_MODEL_HINT") or "chat").strip() or "chat"
    return ""


def interpret_step_with_llamacpp(
    *,
    step: dict[str, Any],
    page_url: str,
    page_text: str,
    verbose: Optional[bool] = None,
) -> AiDecision:
    model = _llamacpp_model_for_template()
    if not model:
        raise RuntimeError(
            "LLAMA_CPP_MODEL must be set in mcp/.env for llamacpp (or LLAMA_CPP_SERVER_MODEL_HINT when using LLAMA_CPP_SERVER_URL only)"
        )

    n = int((os.environ.get("LLAMA_CPP_N") or os.environ.get("PICOLM_N") or "256").strip() or "256")
    max_page = int((os.environ.get("LLAMA_CPP_MAX_PAGE_CHARS") or os.environ.get("PICOLM_MAX_PAGE_CHARS") or "900").strip() or "900")
    prompt_core = _build_compact_prompt(step, page_url, page_text, max_page_chars=max(120, max_page))
    raw_user = prompt_core + _PICOLM_OUTPUT_RULES
    prompt_text = _format_prompt_for_chat(raw_user, model)

    if _verbose_effective(verbose):
        if _llamacpp_server_base_url():
            st = _env_truthy(os.environ.get("LLAMA_CPP_SERVER_STREAM", "1"))
            print(
                f"[llamacpp] llama-server (~{n} max tokens), stream_to_console={st}. "
                "Set LLAMA_CPP_SERVER_STREAM=0 for one-shot JSON response.",
                flush=True,
            )
        else:
            print(
                f"[llamacpp] llama-cli subprocess (~{n} max tokens); cold load is slow. Lower LLAMA_CPP_N to shorten.",
                flush=True,
            )

    combined = _llamacpp_exec_raw(prompt_text=prompt_text, n_tokens=n, verbose=verbose, label="step")
    combined = _strip_leading_prompt_echo(combined, prompt_text)
    normalized = _normalize_picolm_text_for_json(combined)
    try:
        return parse_decision_from_model_text(normalized, prompt_text=prompt_core)
    except Exception:
        fallback = _heuristic_decision_from_text(normalized)
        if fallback is not None:
            if _verbose_effective(verbose):
                print("[llamacpp] fallback parser used (malformed JSON recovered)", flush=True)
            return fallback
        raise


def interpret_steps_batch_with_llamacpp(
    *,
    items: list[tuple[str, dict[str, Any]]],
    page_url: str,
    page_text: str,
    verbose: Optional[bool] = None,
) -> dict[str, AiDecision]:
    if not items:
        return {}
    model = _llamacpp_model_for_template()
    if not model:
        raise RuntimeError(
            "LLAMA_CPP_MODEL must be set (or LLAMA_CPP_SERVER_MODEL_HINT with LLAMA_CPP_SERVER_URL)"
        )

    per = int((os.environ.get("LLAMA_CPP_N") or os.environ.get("PICOLM_N") or "256").strip() or "256")
    max_n = int((os.environ.get("PICOLM_BATCH_MAX_N") or "512").strip() or "512")
    n_tokens = min(max_n, max(per * len(items), per * 2))

    max_page = int((os.environ.get("LLAMA_CPP_MAX_PAGE_CHARS") or os.environ.get("PICOLM_MAX_PAGE_CHARS") or "900").strip() or "900")
    user_core, _meta = _build_batch_user_prompt(
        items=items,
        page_url=page_url,
        page_text=page_text,
        max_page_chars=max(120, max_page),
    )
    raw_user = user_core + (
        "\n\nReply rules: Output only minified JSON object with key results (array). "
        "Same step count and order as Steps. Include id on every element."
    )
    prompt_text = _format_prompt_for_chat(raw_user, model)

    stdout = _llamacpp_exec_raw(prompt_text=prompt_text, n_tokens=n_tokens, verbose=verbose, label="batch")
    stdout = _strip_leading_prompt_echo(stdout, prompt_text)
    ids = [sid for sid, _ in items]
    return _parse_batch_output(stdout, expected_ids=ids, verbose=_verbose_effective(verbose))


def llamacpp_complete(
    prompt_text: str,
    n_tokens: int,
    *,
    verbose: Optional[bool] = None,
    label: str = "complete",
) -> str:
    """One completion: llama-server (if `LLAMA_CPP_SERVER_URL`) or llama-cli/WSL. For tests and scripts."""
    return _llamacpp_exec_raw(prompt_text=prompt_text, n_tokens=n_tokens, verbose=verbose, label=label)
