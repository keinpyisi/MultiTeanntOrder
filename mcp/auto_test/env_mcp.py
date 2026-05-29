"""
Load environment variables from mcp/.env, then mcp/auto_test/.env (overrides).
"""
from __future__ import annotations

import os
from pathlib import Path


def _load_env_file_manual(path: Path, *, override: bool) -> None:
    if not path.is_file():
        return
    try:
        raw = path.read_text(encoding="utf-8")
    except OSError:
        return
    for line in raw.splitlines():
        s = line.strip()
        if not s or s.startswith("#"):
            continue
        if s.startswith("export "):
            s = s[7:].strip()
        if "=" not in s:
            continue
        key, _, val = s.partition("=")
        key = key.strip()
        val = val.strip()
        if len(val) >= 2 and val[0] == val[-1] and val[0] in "\"'":
            val = val[1:-1]
        if not key:
            continue
        if override or key not in os.environ:
            os.environ[key] = val


def load_mcp_dotenv() -> None:
    here = Path(__file__).resolve()
    mcp_root = here.parents[1]
    auto_test = here.parent

    try:
        from dotenv import load_dotenv

        load_dotenv(mcp_root / ".env", override=False)
        load_dotenv(auto_test / ".env", override=True)
    except ImportError:
        _load_env_file_manual(mcp_root / ".env", override=False)
        _load_env_file_manual(auto_test / ".env", override=True)
