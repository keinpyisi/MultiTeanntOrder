from __future__ import annotations

import argparse
import re
import sys
from dataclasses import asdict, dataclass
from pathlib import Path
from typing import Any, Iterable, Optional

import openpyxl

try:
    _HERE = Path(__file__).resolve()
    _ROOT = _HERE.parents[2]
    if str(_ROOT) not in sys.path:
        sys.path.insert(0, str(_ROOT))
except Exception:
    pass

from mcp.auto_test.toon_codec import save_data


@dataclass(frozen=True)
class SheetMeta:
    sheet_name: str
    page_name: Optional[str]
    url: Optional[str]
    total_steps: Optional[int]


@dataclass(frozen=True)
class TestStep:
    sheet_name: str
    page_name: Optional[str]
    url: Optional[str]
    major_no: Optional[int]
    middle_no: Optional[int]
    step_no: Optional[int]
    category: Optional[str]
    title: Optional[str]
    procedure: Optional[str]
    check_location: Optional[str]
    device: Optional[str]
    element: Optional[str]
    check_item: Optional[str]
    expected: Optional[str]
    input_value: Optional[str]
    output_value: Optional[str]
    remarks: Optional[str]
    note: Optional[str]


def _norm_str(v: Any) -> Optional[str]:
    if v is None:
        return None
    if isinstance(v, str):
        s = v.strip()
        return s if s else None
    return str(v).strip() or None


def _find_header_row(ws) -> Optional[int]:
    # The most stable marker across sheets we observed is the literal "PC/SP" column.
    for r in range(1, min(ws.max_row, 200) + 1):
        for c in range(1, min(ws.max_column, 30) + 1):
            v = ws.cell(r, c).value
            if isinstance(v, str) and v.strip() == "PC/SP":
                return r
    return None


def _extract_meta(ws, sheet_name: str) -> SheetMeta:
    page_name = _norm_str(ws.cell(4, 4).value)  # D4 tends to be page name
    url = _norm_str(ws.cell(6, 4).value)  # D6 tends to be target URL

    total_steps = None
    raw_total = ws.cell(3, 8).value  # H3 tends to be "total"
    if isinstance(raw_total, (int, float)):
        total_steps = int(raw_total)
    else:
        s = _norm_str(raw_total)
        if s and s.isdigit():
            total_steps = int(s)

    return SheetMeta(sheet_name=sheet_name, page_name=page_name, url=url, total_steps=total_steps)


def _cell_equals(v: Any, text: str) -> bool:
    return isinstance(v, str) and v.strip() == text


def _find_summary_sheet(wb):
    """
    Find the 集計票/集計表 sheet without relying on the tab name (which can vary).
    We detect by a cell containing '集計票' or '集計表'.
    """
    for name in wb.sheetnames:
        ws = wb[name]
        for r in range(1, min(ws.max_row, 30) + 1):
            for c in range(1, min(ws.max_column, 10) + 1):
                v = ws.cell(r, c).value
                if _cell_equals(v, "集計票") or _cell_equals(v, "集計表"):
                    return ws
    return None


def _iter_summary_page_names(wb) -> list[str]:
    """
    Parse page names listed in 集計票/集計表.

    Expected header row contains:
    - 'No.' (or 'No')
    - '画面・ページ名'
    """
    ws = _find_summary_sheet(wb)
    if ws is None:
        return []

    header_row = None
    col_no = None
    col_page = None

    for r in range(1, min(ws.max_row, 50) + 1):
        for c in range(1, min(ws.max_column, 20) + 1):
            v = ws.cell(r, c).value
            if isinstance(v, str) and v.strip() in ("No.", "No"):
                # Find page-name column in the same row
                for cc in range(1, min(ws.max_column, 20) + 1):
                    vv = ws.cell(r, cc).value
                    if isinstance(vv, str) and vv.strip() == "画面・ページ名":
                        header_row = r
                        col_no = c
                        col_page = cc
                        break
            if header_row is not None:
                break
        if header_row is not None:
            break

    if header_row is None or col_page is None:
        return []

    names: list[str] = []
    for r in range(header_row + 1, ws.max_row + 1):
        no_v = ws.cell(r, col_no).value if col_no else None
        page_v = ws.cell(r, col_page).value
        page = _norm_str(page_v)
        if page is None:
            continue
        # stop at totals
        if page in ("合計",):
            break
        # if No is empty but page has value, still accept (some sheets may omit No)
        if no_v is None and not page:
            continue
        names.append(page)
    return names


def _select_target_sheets(wb, *, sheet_regex: Optional[str], use_summary: bool) -> list[str]:
    targets: list[str] = []
    rx = re.compile(sheet_regex) if sheet_regex else None

    summary_names = _iter_summary_page_names(wb) if use_summary else []

    for sheet_name in wb.sheetnames:
        ws = wb[sheet_name]
        meta = _extract_meta(ws, sheet_name)

        matched = False
        if rx and rx.search(sheet_name):
            matched = True

        if summary_names:
            for page in summary_names:
                # Match either by the page-name cell (D4) or by tab name containing the page name.
                if meta.page_name == page or (page and page in sheet_name):
                    matched = True
                    break

        if matched:
            targets.append(sheet_name)

    return targets


class DiscoveryPatches:
    """Loads learned patches from the discovery file."""
    _FILE = Path(__file__).parent / "discovery" / "patches.json"
    _PATCHES: Dict[str, str] = {}

    @classmethod
    def load(cls) -> Dict[str, str]:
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
    # We load dynamic patches on chaque call or cache it
    if not hasattr(_apply_patches, "_cache"):
        _apply_patches._cache = DiscoveryPatches.load()
    
    for typo, fixed in _apply_patches._cache.items():
        if typo in v:
            v = v.replace(typo, fixed)
    return v


def _iter_steps(wb, *, target_sheets: Iterable[str]) -> list[TestStep]:
    steps: list[TestStep] = []
    for sheet_name in target_sheets:
        if sheet_name not in wb.sheetnames:
            continue
        ws = wb[sheet_name]
        header_row = _find_header_row(ws)
        if header_row is None:
            continue

        meta = _extract_meta(ws, sheet_name)

        last_major = None
        last_middle = None

        # Columns are consistent in this workbook (A..O = 15 cols).
        # A: major, B: middle, C: step, D..O: other fields.
        for r in range(header_row + 1, ws.max_row + 1):
            row = [ws.cell(r, c).value for c in range(1, 16)]

            if all(v is None or (isinstance(v, str) and not v.strip()) for v in row):
                # Stop when we hit a fully blank row after the header block.
                continue

            major = row[0] if isinstance(row[0], (int, float)) else None
            middle = row[1] if isinstance(row[1], (int, float)) else None
            step_no = row[2] if isinstance(row[2], (int, float)) else None

            if major is not None:
                last_major = int(major)
            if middle is not None:
                last_middle = int(middle)

            if step_no is None:
                # Many rows in the workbook are part of a multi-row block; if no step number, skip.
                continue

            step = TestStep(
                sheet_name=sheet_name,
                page_name=meta.page_name,
                url=meta.url,
                major_no=last_major,
                middle_no=last_middle,
                step_no=int(step_no),
                category=_norm_str(row[3]),
                title=_apply_patches(_norm_str(row[4])),
                procedure=_apply_patches(_norm_str(row[5])),
                check_location=_norm_str(row[6]),
                device=_norm_str(row[7]),
                element=_apply_patches(_norm_str(row[8])),
                check_item=_apply_patches(_norm_str(row[9])),
                expected=_apply_patches(_norm_str(row[10])),
                input_value=_norm_str(row[11]),
                output_value=_norm_str(row[12]),
                remarks=_norm_str(row[13]),
                note=_norm_str(row[14]),
            )
            steps.append(step)

    return steps


def parse_workbook(xlsm_path: Path, *, sheet_regex: Optional[str], use_summary: bool) -> dict[str, Any]:
    wb = openpyxl.load_workbook(str(xlsm_path), data_only=True, keep_vba=True)
    target_sheets = _select_target_sheets(wb, sheet_regex=sheet_regex, use_summary=use_summary)
    steps = _iter_steps(wb, target_sheets=target_sheets)
    return {
        "source": str(xlsm_path),
        "target_sheets": target_sheets,
        "target_sheets_count": len(target_sheets),
        "steps": [asdict(s) for s in steps],
    }


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("xlsm", type=Path, help="Path to the .xlsm test sheet")
    ap.add_argument(
        "--sheet-regex",
        type=str,
        default=None,
        help="Regex to select sheets by tab name (combined with 集計票/集計表 list when enabled).",
    )
    ap.add_argument(
        "--no-summary",
        action="store_true",
        help="Do not use 集計票/集計表 to discover target sheets.",
    )
    ap.add_argument(
        "-o",
        "--out",
        type=Path,
        default=Path("mcp/auto_test/out/test_steps.toon"),
        help="Output path (.toon recommended, .json also supported)",
    )
    args = ap.parse_args()

    payload = parse_workbook(args.xlsm, sheet_regex=args.sheet_regex, use_summary=not args.no_summary)
    save_data(args.out, payload)
    print(
        f"Wrote {args.out} (sheets={payload.get('target_sheets_count')}, steps={len(payload['steps'])})"
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
