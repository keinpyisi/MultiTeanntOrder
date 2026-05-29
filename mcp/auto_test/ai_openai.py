from __future__ import annotations

import base64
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


def interpret_step_with_openai(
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
    Uses OpenAI Chat Completions API.
    Supports Vision if image_path is provided and model supports it (e.g. gpt-4o).
    """
    key = api_key or _env("OPENAI_API_KEY")
    if not key:
        raise RuntimeError(
            "OPENAI_API_KEY is not set in environment or mcp/.env.\n"
            "Get one at https://platform.openai.com/"
        )

    prompt_text = build_prompt_text(step=step, page_url=page_url, page_text=page_text, ax_tree=ax_tree)

    # Prepare message content
    content = [{"type": "text", "text": prompt_text}]

    if image_path and image_path.exists():
        with open(image_path, "rb") as image_file:
            data = base64.b64encode(image_file.read()).decode("utf-8")
        content.append({
            "type": "image_url",
            "image_url": {
                "url": f"data:image/png;base64,{data}"
            }
        })

    url = "https://api.openai.com/v1/chat/completions"
    payload = {
        "model": model_id,
        "messages": [
            {
                "role": "user",
                "content": content
            }
        ],
        "temperature": 0,
        "response_format": {"type": "json_object"} if "gpt-4o" in model_id or "gpt-4-turbo" in model_id else None
    }

    body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
    headers = {
        "Content-Type": "application/json",
        "Authorization": f"Bearer {key}"
    }
    
    req = urllib.request.Request(url, data=body, headers=headers, method="POST")
    
    try:
        with urllib.request.urlopen(req) as resp:
            raw = resp.read().decode("utf-8", errors="replace")
            data = json.loads(raw)
    except urllib.error.HTTPError as e:
        err_body = e.read().decode("utf-8", errors="replace")[:800]
        raise RuntimeError(f"OpenAI API HTTP {e.code}: {err_body}") from e
    except Exception as e:
        raise RuntimeError(f"OpenAI API connection failed: {e}") from e

    try:
        choices = data.get("choices", [])
        if not choices:
             raise ValueError("No choices returned from OpenAI")
        
        message = choices[0].get("message", {})
        text = message.get("content", "").strip()
        if not text:
            raise ValueError("Empty content returned from OpenAI")
            
    except Exception as e:
        out_dir = Path("mcp/auto_test/out/ai")
        out_dir.mkdir(parents=True, exist_ok=True)
        (out_dir / "last_raw_response_openai.json").write_text(json.dumps(data, indent=2), encoding="utf-8")
        raise RuntimeError(f"Failed to parse OpenAI response structure: {e}") from e

    return parse_decision_from_model_text(text, prompt_text=prompt_text)
