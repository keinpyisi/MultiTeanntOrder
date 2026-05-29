"""
PicoLM smoke test — same env/CLI shape as run_ui_smoke --ai-picolm, without Playwright.

By default this run uses a *fast* profile (small -n and short page text) so CPU inference
does not sit silent for 5–15+ minutes after '---'.

  python mcp/auto_test/test_picolm.py              # fast (overrides PICOLM_N / page size)
  python mcp/auto_test/test_picolm.py --verbose
  python mcp/auto_test/test_picolm.py --full       # use mcp/.env PICOLM_N and page limits (slow)
  python mcp/auto_test/test_picolm.py --binary-only
"""
from __future__ import annotations

import argparse
import os
import subprocess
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
    """Minimal picolm invocation (docs-style); checks exe/model/cwd only."""
    load_mcp_dotenv()
    from mcp.auto_test.ai_picolm import schedule_picolm_prewarm_once  # noqa: E402

    schedule_picolm_prewarm_once()
    exe = (os.environ.get("PICOLM_EXE") or "").strip()
    model = (os.environ.get("PICOLM_MODEL") or "").strip()
    cwd = (os.environ.get("PICOLM_CWD") or "").strip() or None
    j = int(os.environ.get("PICOLM_J", "4"))
    if not exe or not model:
        print("Set PICOLM_EXE and PICOLM_MODEL in mcp/.env", file=sys.stderr)
        return 1
    cmd = [exe, model, "-p", "Say OK in one word.", "-n", "16", "-j", str(j), "-t", "0"]
    print("[test] binary-only:", cmd[:4], "... -n 16 -j", j, flush=True)
    t0 = time.perf_counter()
    r = subprocess.run(
        cmd,
        capture_output=True,
        text=True,
        encoding="utf-8",
        errors="replace",
        cwd=cwd,
        timeout=120,
        shell=False,
    )
    dt = time.perf_counter() - t0
    out = (r.stdout or "").strip()
    err = (r.stderr or "").strip()
    if verbose and err:
        print(err, flush=True)
    print(f"[test] exit={r.returncode} elapsed_s={dt:.2f} stdout={out[:200]!r}", flush=True)
    return 0 if r.returncode == 0 and out else 1


def main() -> int:
    ap = argparse.ArgumentParser(description="Test PicoLM using mcp/.env (before full UI smoke).")
    ap.add_argument("--verbose", "-v", action="store_true", help="Stream PicoLM stderr + runner logs")
    ap.add_argument(
        "--full",
        action="store_true",
        help="Do not override PICOLM_N / PICOLM_MAX_PAGE_CHARS (matches slow real UI smoke on CPU).",
    )
    ap.add_argument(
        "--quick",
        action="store_true",
        help="Default fast run: PICOLM_N=96 instead of 72. With --full: override .env to PICOLM_N=96 only.",
    )
    ap.add_argument(
        "--binary-only",
        action="store_true",
        help="Skip decision JSON; only run a short -p generation (isolates exe/model).",
    )
    args = ap.parse_args()

    if args.binary_only:
        return _run_binary_only(verbose=args.verbose)

    load_mcp_dotenv()
    from mcp.auto_test.ai_picolm import schedule_picolm_prewarm_once  # noqa: E402

    schedule_picolm_prewarm_once()
    if args.full:
        if args.quick:
            os.environ["PICOLM_N"] = "96"
        print(
            "[test] --full: using mcp/.env for PICOLM_N / PICOLM_MAX_PAGE_CHARS (may be very slow on CPU).",
            flush=True,
        )
    else:
        # Fast defaults so JSON grammar test finishes quickly, but still has room to close JSON.
        os.environ["PICOLM_N"] = "128" if args.quick else "112"
        os.environ["PICOLM_MAX_PAGE_CHARS"] = "320"
        print(
            f"[test] fast profile: PICOLM_N={os.environ['PICOLM_N']} PICOLM_MAX_PAGE_CHARS="
            f"{os.environ['PICOLM_MAX_PAGE_CHARS']} (use --full for .env values)",
            flush=True,
        )

    from mcp.auto_test.ai_picolm import interpret_step_with_picolm  # noqa: E402

    step: dict = {
        "procedure": None,
        "check_location": None,
        "device": None,
        "element": "ログイン",
        "check_item": "ログインボタン",
        "expected": "表示されること",
    }
    print("[test] interpret_step_with_picolm (same path as run_ui_smoke --ai-picolm)", flush=True)
    t0 = time.perf_counter()
    try:
        d = interpret_step_with_picolm(
            step=step,
            page_url="https://example.com/login",
            page_text="Login\nID\nPassword\nSubmit",
            verbose=args.verbose or None,
        )
    except Exception as e:
        print(f"[test] FAIL: {e}", file=sys.stderr, flush=True)
        return 1
    dt = time.perf_counter() - t0
    print(f"[test] OK elapsed_s={dt:.2f}", flush=True)
    print(f"[test] action={d.action!r} locator={d.locator!r}", flush=True)
    print(f"[test] locators_count={len(d.locators or [])}", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
