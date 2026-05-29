from __future__ import annotations

import json
import re
from dataclasses import dataclass
from pathlib import Path
from typing import Any, Optional

# Qwen / DeepSeek-style blocks that appear before JSON in chat models
_THINKING_BLOCK_RE = re.compile(
    r"<(?:think|redacted_thinking)\b[^>]*>[\s\S]*?</(?:think|redacted_thinking)\b[^>]*>",
    re.IGNORECASE,
)
# Unclosed thinking (truncated stream): drop from opening tag through end
_THINKING_OPEN_RE = re.compile(
    r"^[\s\S]*?<(?:think|redacted_thinking)\b[^>]*>",
    re.IGNORECASE,
)


def _strip_thinking_before_json(s: str) -> str:
    s = (s or "").strip()
    if not s:
        return s
    s = _THINKING_BLOCK_RE.sub("", s).strip()
    if "{" not in s and _THINKING_OPEN_RE.search(s):
        s = _THINKING_OPEN_RE.sub("", s).strip()
    i = s.find("{")
    if i > 0:
        s = s[i:].lstrip()
    return s


def _looks_like_ai_decision(d: dict[str, Any]) -> bool:
    if "action" not in d:
        return False
    # Reject echoes of our request JSON (step/page blob) that lack a real decision
    if "step" in d and "page" in d and "locator" not in d and "locators" not in d:
        return False
    return True


def _balanced_brace_substrings(s: str) -> list[str]:
    """Top-level {...} spans; respects double-quoted strings and backslash escapes."""
    out: list[str] = []
    n = len(s)
    i = 0
    while i < n:
        if s[i] != "{":
            i += 1
            continue
        depth = 0
        in_str = False
        esc = False
        start = i
        j = i
        while j < n:
            c = s[j]
            if esc:
                esc = False
            elif c == "\\" and in_str:
                esc = True
            elif c == '"':
                in_str = not in_str
            elif not in_str:
                if c == "{":
                    depth += 1
                elif c == "}":
                    depth -= 1
                    if depth == 0:
                        out.append(s[start : j + 1])
                        break
            j += 1
        i += 1
    return sorted(set(out), key=len, reverse=True)


def _try_parse_decision_json(candidate: str) -> Optional[dict[str, Any]]:
    candidate = candidate.strip()
    for _ in range(12):
        try:
            obj = json.loads(candidate)
            if isinstance(obj, dict) and _looks_like_ai_decision(obj):
                return obj
            if isinstance(obj, list):
                for item in obj:
                    if isinstance(item, dict) and _looks_like_ai_decision(item):
                        return item
                for item in obj:
                    if isinstance(item, dict):
                        for k in ("decision", "response", "output", "result"):
                            inner = item.get(k)
                            if isinstance(inner, dict) and _looks_like_ai_decision(inner):
                                return inner
            return None
        except json.JSONDecodeError as e:
            msg = e.msg or ""
            if ("Invalid \\escape" in msg or "Invalid \\u" in msg) and e.pos is not None and 0 <= e.pos < len(candidate):
                candidate = candidate[: e.pos] + "\\" + candidate[e.pos:]
                continue
            break
    return None


@dataclass(frozen=True)
class AiDecision:
    action: str
    locator: dict[str, Any]
    locators: Optional[list[dict[str, Any]]] = None
    value: Optional[str] = None
    url_contains: Optional[str] = None
    input_tokens: Optional[int] = None
    output_tokens: Optional[int] = None
    input_tokens_estimate: Optional[int] = None
    output_tokens_estimate: Optional[int] = None


INSTRUCTION = (
    "You are a test engineer. Decide how to execute this step in a browser.\n"
    "Return STRICT JSON only with keys: action, locator, locators, value?, url_contains?.\n"
    "action must be one of: assert_visible, assert_fillable, fill, click, assert_url_contains.\n"
    "You MUST provide locators as an ordered array of candidates (best-first). Also set locator=locators[0].\n"
    "Each locator must be one of:\n"
    '  {"kind":"role","role":"button|textbox|checkbox|link|combobox|listitem|menuitem","name":"..."}\n'
    '  {"kind":"label","text":"..."}\n'
    '  {"kind":"placeholder","text":"..."}\n'
    '  {"kind":"text","text":"...","exact":false}\n'
    '  {"kind":"css","selector":"..."}\n'
    "IMPORTANT for JAPANESE & ICONS:\n"
    "1. Websites often use '〜' (U+301C) or '～' (U+FF5E). Try BOTH versions in separate candidates.\n"
    "2. If an item is in a SIDEBAR (サイドメニュー), try role 'link', 'menuitem', or 'text' with exact:false.\n"
    "3. NEVER use 'exact':true for Japanese strings. Always use 'exact':false.\n"
    "4. If you cannot find the exact string for 'check_item', prioritize finding synonyms or common typos (e.g. '経緯集計' vs '経費集計').\n"
    "5. ICON INTELLIGENCE: Many buttons have no text labels. Identify icons by their VISUAL FUNCTION:\n"
    "   - NAVIGATION Toggles: Look for chevrons (<, >, ∧, ∨), bars (hamburger), or arrows near the edges of panels.\n"
    "   - ACTIONS: Search for standardized symbols (Gear = Settings, Bell = Notifications, Trash = Delete, Magnifying Glass = Search).\n"
    "6. PROXIMITY & CONTEXT: If a step mentions a 'Sidebar', focus on the leftmost or rightmost 20% of the screen. If it's a 'Header', focus on the top 15%.\n"
    "7. BILINGUAL FLEXIBILITY: Assume technical attributes (ARIA labels, IDs, Titles) may be in English even on non-English sites.\n"
    "8. BRANDING: The primary logo or company name is usually the top-left-most significant image or text link in the header.\n"
)


def build_prompt_text(*, step: dict[str, Any], page_url: str, page_text: str, ax_tree: Optional[dict[str, Any]] = None, max_page_chars: int = 6000) -> str:
    page_text = (page_text or "").strip()
    if len(page_text) > max_page_chars:
        page_text = page_text[:max_page_chars]
    prompt = {
        "step": {
            "procedure": step.get("procedure"),
            "check_location": step.get("check_location"),
            "device": step.get("device"),
            "element": step.get("element"),
            "check_item": step.get("check_item"),
            "expected": step.get("expected"),
        },
        "page": {
            "url": page_url,
            "text_excerpt": page_text,
            "ax_tree": ax_tree
        },
        "instruction": INSTRUCTION,
    }
    return json.dumps(prompt, ensure_ascii=False)


def _extract_json_object(text: str) -> dict[str, Any]:
    s = _strip_thinking_before_json(text or "")
    if not s:
        raise ValueError("Empty model text")

    got = _try_parse_decision_json(s)
    if got is not None:
        return got

    for sub in _balanced_brace_substrings(s):
        got = _try_parse_decision_json(sub)
        if got is not None:
            return got

    # Legacy: any single JSON object (Bedrock often obeys schema exactly)
    try:
        obj = json.loads(s)
        if isinstance(obj, dict):
            return obj
    except Exception:
        pass
    i = s.find("{")
    j = s.rfind("}")
    if i == -1 or j == -1 or j <= i:
        raise ValueError(f"No JSON object found in: {s[:200]}")
    candidate = s[i : j + 1]
    obj = json.loads(candidate)
    if not isinstance(obj, dict):
        raise ValueError("Extracted JSON is not an object")
    return obj


def parse_decision_from_model_text(
    text: str, *, prompt_text: str, input_tokens: Optional[int] = None, output_tokens: Optional[int] = None
) -> AiDecision:
    try:
        decision = _extract_json_object(text)
    except Exception as e:
        out_dir = Path("mcp/auto_test/out/ai")
        out_dir.mkdir(parents=True, exist_ok=True)
        (out_dir / "last_text.txt").write_text(text, encoding="utf-8")
        raise RuntimeError(f"Failed to parse model JSON: {e}") from e

    locators = decision.get("locators")
    if isinstance(locators, list):
        locators = [x for x in locators if isinstance(x, dict)]
    else:
        locators = None

    primary = decision.get("locator")
    if not isinstance(primary, dict):
        primary = (locators[0] if locators else None) or {}

    in_est = max(1, len(prompt_text) // 4)
    out_est = max(1, len(text) // 4)

    return AiDecision(
        action=str(decision["action"]),
        locator=dict(primary),
        locators=locators,
        value=decision.get("value"),
        url_contains=decision.get("url_contains"),
        input_tokens=input_tokens,
        output_tokens=output_tokens,
        input_tokens_estimate=in_est,
        output_tokens_estimate=out_est,
    )
