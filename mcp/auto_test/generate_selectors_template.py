from __future__ import annotations

import argparse
import sys
from collections import defaultdict
from pathlib import Path
from typing import Any, Optional

try:
    _HERE = Path(__file__).resolve()
    _ROOT = _HERE.parents[2]
    if str(_ROOT) not in sys.path:
        sys.path.insert(0, str(_ROOT))
except Exception:
    pass

from mcp.auto_test.toon_codec import load_data, save_data

def _norm_str(v: Any) -> Optional[str]:
    if v is None:
        return None
    if isinstance(v, str):
        s = v.strip()
        return s if s else None
    return str(v).strip() or None


class DiscoveryPatches:
    """Loads learned patches from the discovery file."""
    _FILE = Path(__file__).parent / "discovery" / "patches.json"
    _PATCHES: dict[str, str] = {}

    @classmethod
    def load(cls) -> dict[str, str]:
        patches = cls._PATCHES.copy()
        try:
            if cls._FILE.exists():
                import json
                learned = json.loads(cls._FILE.read_text(encoding="utf-8"))
                if isinstance(learned, dict):
                    patches.update(learned)
        except Exception:
            pass
        return patches


def _apply_patches(v: Optional[str]) -> Optional[str]:
    if v is None:
        return None
    
    if not hasattr(_apply_patches, "_cache"):
        _apply_patches._cache = DiscoveryPatches.load()
    
    for typo, fixed in _apply_patches._cache.items():
        if typo in v:
            v = v.replace(typo, fixed)
    return v


def _guess_selector(step: dict[str, Any]) -> str:
    """
    Produce a best-effort placeholder selector.

    Notes:
    - If you see "role=button name=..." that's a mini-syntax supported by the runner.
    - Otherwise use Playwright/CSS selectors.
    """
    check_item = _norm_str(step.get("check_item")) or ""
    element = _norm_str(step.get("element")) or ""

    if check_item:
        if "ボタン" in element:
            return f"role=button name={check_item}"
        if "チェックボックス" in element:
            return f"role=checkbox name={check_item}"
        if "プルダウン" in element or "セレクト" in element:
            return f"role=combobox name={check_item}"
        if "入力" in element or "テキスト" in element:
            # Many pages use accessible labels; if not, replace with a CSS selector.
            return f"role=textbox name={check_item}"

    return ""


def generate(test_steps_json: Path) -> dict[str, dict[str, str]]:
    payload = load_data(test_steps_json)
    steps = payload.get("steps", [])

    by_sheet: dict[str, dict[str, dict[str, Any]]] = defaultdict(dict)
    for s in steps:
        sheet = _norm_str(s.get("sheet_name"))
        check_item = _apply_patches(_norm_str(s.get("check_item")))
        if not sheet or not check_item:
            continue

        # Keep first occurrence (good enough for a template).
        if check_item not in by_sheet[sheet]:
            by_sheet[sheet][check_item] = s

    out: dict[str, dict[str, str]] = {}
    for sheet, items in sorted(by_sheet.items(), key=lambda kv: kv[0]):
        out[sheet] = {}
        for check_item, step in sorted(items.items(), key=lambda kv: kv[0]):
            guess = _guess_selector(step)
            out[sheet][check_item] = guess

    return out


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--json", type=Path, default=Path("mcp/auto_test/out/test_steps.toon"))
    ap.add_argument("--out", type=Path, default=Path("mcp/auto_test/selectors.toon"))
    args = ap.parse_args()

    mapping = generate(args.json)
    save_data(args.out, mapping)
    print(f"Wrote {args.out} (sheets={len(mapping)})")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())

