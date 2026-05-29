"""
Smoke test for llama.cpp via mcp/.env (no Playwright).

  python mcp/auto_test/test_llamacpp.py --binary-only
  python mcp/auto_test/test_llamacpp.py --verbose

Why --binary-only can sit “silent” for a long time (especially with WSL):
  Each run starts a fresh llama-cli process. Almost all wall time is loading the
  GGUF (mmap + graph) and WSL startup—not the short test prompt or -n cap.
  Subprocess output is captured until the process exits, so nothing prints until done.
"""
from __future__ import annotations

import argparse
import os
import sys
import time
from pathlib import Path

try:
    sys.stdout.reconfigure(encoding="utf-8")  # type: ignore[attr-defined]
except Exception:
    pass

_HERE = Path(__file__).resolve()
_REPO_ROOT = _HERE.parents[2]
if str(_REPO_ROOT) not in sys.path:
    sys.path.insert(0, str(_REPO_ROOT))

from mcp.auto_test.env_mcp import load_mcp_dotenv  # noqa: E402


def _run_binary_only(*, verbose: bool) -> int:
    load_mcp_dotenv()
    from mcp.auto_test.ai_llamacpp import llamacpp_complete, schedule_llamacpp_prewarm_once  # noqa: E402

    schedule_llamacpp_prewarm_once()
    n_quick = int((os.environ.get("LLAMA_CPP_TEST_BINARY_N") or "16").strip() or "16")
    server = bool((os.environ.get("LLAMA_CPP_SERVER_URL") or "").strip())
    mode = "llama-server (HTTP SSE)" if server else "llama-cli / WSL subprocess"
    print(f"[test] binary-only mode={mode}", flush=True)
    if not server:
        print(
            "[test] Cold llama-cli run: loading GGUF (+ WSL if LLAMA_CPP_WSL=1) dominates time; "
            "use LLAMA_CPP_SERVER_URL for a kept-warm server and streamed tokens with -v.",
            flush=True,
        )
    vb = True if verbose else None
    t0 = time.perf_counter()
    try:
        out = llamacpp_complete(
            "Reply with the single word OK.",
            max(1, n_quick),
            verbose=vb,
            label="binary",
        )
    except RuntimeError as e:
        print(str(e), file=sys.stderr)
        if server:
            print("Check LLAMA_CPP_SERVER_URL and that llama-server is running (GET /health).", file=sys.stderr)
        else:
            print(
                "Set LLAMA_CPP_CLI and LLAMA_CPP_MODEL (WSL: LLAMA_CPP_WSL=1 + Linux paths), "
                "or set LLAMA_CPP_SERVER_URL for llama-server.",
                file=sys.stderr,
            )
        return 1
    dt = time.perf_counter() - t0
    print(f"[test] OK elapsed_s={dt:.2f} stdout={out[:200]!r}", flush=True)
    return 0 if out else 1


def main() -> int:
    ap = argparse.ArgumentParser(description="Test llama-cli using mcp/.env.")
    ap.add_argument("--verbose", "-v", action="store_true")
    ap.add_argument("--binary-only", action="store_true")
    args = ap.parse_args()

    if args.binary_only:
        return _run_binary_only(verbose=args.verbose)

    load_mcp_dotenv()
    from mcp.auto_test.ai_llamacpp import interpret_step_with_llamacpp, schedule_llamacpp_prewarm_once  # noqa: E402

    schedule_llamacpp_prewarm_once()
    os.environ.setdefault("LLAMA_CPP_N", "384")
    os.environ.setdefault("LLAMA_CPP_MAX_PAGE_CHARS", "320")

    step: dict = {
        "procedure": None,
        "check_location": None,
        "device": None,
        "element": "ログイン",
        "check_item": "ログインボタン",
        "expected": "表示されること",
    }
    print("[test] interpret_step_with_llamacpp", flush=True)
    t0 = time.perf_counter()
    try:
        d = interpret_step_with_llamacpp(
            step=step,
            page_url="https://example.com/login",
            page_text="Login\nID\nPassword\nSubmit",
            verbose=args.verbose or None,
        )
    except Exception as e:
        print(f"[test] FAIL: {e}", file=sys.stderr, flush=True)
        return 1
    dt = time.perf_counter() - t0
    print(f"[test] OK elapsed_s={dt:.2f} action={d.action!r}", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
