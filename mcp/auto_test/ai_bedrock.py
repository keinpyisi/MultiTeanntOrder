from __future__ import annotations

import json
import os
from pathlib import Path
from typing import Any, Optional

from mcp.auto_test.ai_common import AiDecision, build_prompt_text, parse_decision_from_model_text


def _env(name: str, default: Optional[str] = None) -> Optional[str]:
    v = os.environ.get(name)
    if v is None:
        return default
    v = v.strip()
    return v if v else default


# Back-compat: re-export
__all__ = ["AiDecision", "interpret_step_with_bedrock"]


def interpret_step_with_bedrock(
    *,
    step: dict[str, Any],
    page_url: str,
    page_text: str,
    model_id: str,
    region: Optional[str] = None,
    image_path: Optional[Path] = None,
    ax_tree: Optional[dict[str, Any]] = None,
) -> AiDecision:
    """
    Uses AWS Bedrock Runtime. Requires AWS credentials configured on the machine.
    Supports Vision if image_path is provided and model supports it (e.g. Claude 3).
    """
    try:
        import boto3  # type: ignore
    except Exception as e:  # pragma: no cover
        raise RuntimeError("boto3 is not installed. Run: python -m pip install -r mcp/auto_test/requirements.txt") from e

    from botocore.config import Config
    region_name = region or _env("AWS_REGION") or _env("AWS_DEFAULT_REGION") or "ap-northeast-1"
    
    # Configure retries and timeouts to handle staging environment latency
    retry_config = Config(
        region_name=region_name,
        retries={
            'max_attempts': 5,
            'mode': 'standard'
        },
        read_timeout=300,  # 5 minutes
        connect_timeout=60
    )
    client = boto3.client("bedrock-runtime", config=retry_config)

    prompt_raw = build_prompt_text(step=step, page_url=page_url, page_text=page_text, ax_tree=ax_tree)
    prompt_data = json.loads(prompt_raw)
    instruction = prompt_data.pop("instruction", "")
    final_prompt = f"INSTRUCTIONS:\n{instruction}\n\nTEST CONTEXT:\n{json.dumps(prompt_data, ensure_ascii=False)}"

    # Prepare message content
    content = [{"type": "text", "text": final_prompt}]
    
    if image_path and image_path.exists():
        import base64
        with open(image_path, "rb") as image_file:
            data = base64.b64encode(image_file.read()).decode("utf-8")
        content.append({
            "type": "image",
            "source": {
                "type": "base64",
                "media_type": "image/png",
                "data": data
            }
        })

    body = {
        "anthropic_version": "bedrock-2023-05-31",
        "max_tokens": 1024,
        "temperature": 0,
        "messages": [
            {
                "role": "user",
                "content": content,
            }
        ],
    }

    resp = client.invoke_model(modelId=model_id, body=json.dumps(body).encode("utf-8"))
    raw = resp["body"].read().decode("utf-8", errors="replace")
    data = json.loads(raw)

    text_parts: list[str] = []
    if isinstance(data, dict):
        content = data.get("content")
        if isinstance(content, list):
            for part in content:
                if isinstance(part, dict):
                    t = part.get("text")
                    if isinstance(t, str) and t.strip():
                        text_parts.append(t.strip())
    text = "\n".join(text_parts).strip()
    if not text:
        raise RuntimeError(f"Bedrock returned empty content: {raw[:200]}")

    usage = data.get("usage") if isinstance(data, dict) else None
    in_tok = usage.get("input_tokens") if isinstance(usage, dict) else None
    out_tok = usage.get("output_tokens") if isinstance(usage, dict) else None
    in_i = int(in_tok) if isinstance(in_tok, int) else None
    out_i = int(out_tok) if isinstance(out_tok, int) else None

    try:
        return parse_decision_from_model_text(text, prompt_text=final_prompt, input_tokens=in_i, output_tokens=out_i)
    except Exception:
        out_dir = Path("mcp/auto_test/out/ai")
        out_dir.mkdir(parents=True, exist_ok=True)
        (out_dir / "last_raw_response.json").write_text(raw, encoding="utf-8")
        raise
