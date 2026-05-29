from __future__ import annotations

import json
import os
import urllib.request
import urllib.error
from pathlib import Path
from typing import Any, Optional

from mcp.auto_test.ai_common import AiDecision, build_prompt_text, parse_decision_from_model_text


def _env(name: str, default: Optional[str] = None) -> Optional[str]:
    v = os.environ.get(name)
    if v is None:
        return default
    v = v.strip()
    return v if v else default


def interpret_step_with_google(
    *,
    step: dict[str, Any],
    page_url: str,
    page_text: str,
    model_id: str,
    api_key: Optional[str] = None,
    image_path: Optional[Path] = None,
    ax_tree: Optional[dict[str, Any]] = None,
) -> AiDecision:
    """
    Uses Google Gemini API (Representing 'Antigravity' models).
    Supports Vision if image_path is provided.
    """
    key = api_key or _env("GOOGLE_API_KEY") or _env("GEMINI_API_KEY")
    if not key:
        raise RuntimeError(
            "GOOGLE_API_KEY or GEMINI_API_KEY is not set in environment or mcp/.env.\n"
            "Get one at https://aistudio.google.com/"
        )

    prompt_text = build_prompt_text(step=step, page_url=page_url, page_text=page_text, ax_tree=ax_tree)

    prompt_data = json.loads(prompt_text)
    instruction = prompt_data.pop("instruction", "")
    
    # Emphasize instructions at the top level for Gemini
    final_prompt = f"INSTRUCTIONS:\n{instruction}\n\nTEST CONTEXT:\n{json.dumps(prompt_data, ensure_ascii=False)}"
    parts = [{"text": final_prompt}]

    if image_path and image_path.exists():
        import base64
        with open(image_path, "rb") as f:
            data = base64.b64encode(f.read()).decode("utf-8")
        parts.append({
            "inline_data": {
                "mime_type": "image/png",
                "data": data
            }
        })

    # Gemini API expects this payload structure
    url = f"https://generativelanguage.googleapis.com/v1beta/models/{model_id}:generateContent?key={key}"
    payload = {
        "contents": [{"parts": parts}],
        "generationConfig": {
            "temperature": 0,
            "maxOutputTokens": 1024,
        }
    }

    body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
    headers = {"Content-Type": "application/json"}
    
    req = urllib.request.Request(url, data=body, headers=headers, method="POST")
    
    try:
        with urllib.request.urlopen(req) as resp:
            raw = resp.read().decode("utf-8", errors="replace")
            data = json.loads(raw)
    except urllib.error.HTTPError as e:
        err_body = e.read().decode("utf-8", errors="replace")[:800]
        raise RuntimeError(f"Gemini API HTTP {e.code}: {err_body}") from e
    except Exception as e:
        raise RuntimeError(f"Gemini API connection failed: {e}") from e

    # Extract text from Gemini response structure: candidates[0].content.parts[0].text
    try:
        candidates = data.get("candidates", [])
        if not candidates:
             raise ValueError("No candidates returned from Gemini")
        
        parts = candidates[0].get("content", {}).get("parts", [])
        if not parts:
            raise ValueError("No parts returned in Gemini candidate")
            
        text = parts[0].get("text", "").strip()
        if not text:
            raise ValueError("Empty text returned from Gemini")
            
    except Exception as e:
        out_dir = Path("mcp/auto_test/out/ai")
        out_dir.mkdir(parents=True, exist_ok=True)
        (out_dir / "last_raw_response_google.json").write_text(json.dumps(data, indent=2), encoding="utf-8")
        raise RuntimeError(f"Failed to parse Gemini response structure: {e}") from e

    # Gemini can sometimes wrap JSON in markdown blocks even with responseMimeType
    if text.startswith("```"):
        # Very simple strip
        text = text.strip()
        if text.startswith("```json"):
            text = text[7:]
        elif text.startswith("```"):
            text = text[3:]
        if text.endswith("```"):
            text = text[:-3]
        text = text.strip()

    return parse_decision_from_model_text(text, prompt_text=final_prompt)
