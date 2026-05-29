from __future__ import annotations

import json
from pathlib import Path
from typing import Any

JSON_FALLBACK_BEGIN = "# __JSON_FALLBACK_BEGIN__"
JSON_FALLBACK_END = "# __JSON_FALLBACK_END__"


def _scalar(v: Any) -> str:
    if v is None:
        return "null"
    if isinstance(v, bool):
        return "true" if v else "false"
    if isinstance(v, (int, float)):
        return str(v)
    s = str(v)
    if any(ch in s for ch in [",", ":", "{", "}", "[", "]", "\n"]):
        return json.dumps(s, ensure_ascii=False)
    return s


def _to_toon(data: Any, indent: int = 0) -> list[str]:
    pad = "  " * indent
    out: list[str] = []
    if isinstance(data, dict):
        for k, v in data.items():
            if isinstance(v, (dict, list)):
                out.append(f"{pad}{k}:")
                out.extend(_to_toon(v, indent + 1))
            else:
                out.append(f"{pad}{k}: {_scalar(v)}")
        return out
    if isinstance(data, list):
        # Compact tabular form when list items are uniform dicts.
        if data and all(isinstance(x, dict) for x in data):
            keys = list(data[0].keys())
            if all(list(x.keys()) == keys for x in data):
                out.append(f"{pad}[{len(data)}]{{{','.join(keys)}}}:")
                for row in data:
                    vals = ",".join(_scalar(row.get(k)) for k in keys)
                    out.append(f"{pad}  {vals}")
                return out
        for item in data:
            if isinstance(item, (dict, list)):
                out.append(f"{pad}-")
                out.extend(_to_toon(item, indent + 1))
            else:
                out.append(f"{pad}- {_scalar(item)}")
        return out
    out.append(f"{pad}{_scalar(data)}")
    return out


def dumps_toon(data: Any) -> str:
    # Human-readable TOON + embedded JSON fallback for reliable roundtrip.
    toon = "\n".join(_to_toon(data))
    fallback = json.dumps(data, ensure_ascii=False, indent=2)
    return f"{toon}\n\n{JSON_FALLBACK_BEGIN}\n{fallback}\n{JSON_FALLBACK_END}\n"


def loads_toon(text: str) -> Any:
    lines = text.splitlines()
    try:
        i = lines.index(JSON_FALLBACK_BEGIN)
        j = lines.index(JSON_FALLBACK_END)
    except ValueError as e:
        raise ValueError("TOON file missing JSON fallback markers") from e
    json_text = "\n".join(lines[i + 1 : j]).strip()
    return json.loads(json_text)


def load_data(path: Path) -> Any:
    text = path.read_text(encoding="utf-8")
    if path.suffix.lower() == ".json":
        return json.loads(text)
    if path.suffix.lower() == ".toon":
        return loads_toon(text)
    # Auto-detect for convenience.
    if JSON_FALLBACK_BEGIN in text and JSON_FALLBACK_END in text:
        return loads_toon(text)
    return json.loads(text)


def save_data(path: Path, data: Any) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    if path.suffix.lower() == ".toon":
        path.write_text(dumps_toon(data), encoding="utf-8")
    else:
        path.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")

