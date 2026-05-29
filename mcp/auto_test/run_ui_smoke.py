from __future__ import annotations

import argparse
import json
import logging
import os
import re
import sys
from dataclasses import dataclass
from datetime import datetime
from pathlib import Path
from typing import Any, Optional, Dict, List

# Global config for AI
_GLOBAL_AI_CFG: Optional[dict[str, Any]] = None
_GLOBAL_DISCOVERED_LINKS: set[str] = set()
_LOG: Optional[logging.Logger] = None

def _setup_logging(out_dir: Path):
    global _LOG
    out_dir.mkdir(parents=True, exist_ok=True)
    ts = datetime.now().strftime("%Y%m%d_%H%M%S")
    log_file = out_dir / f"ui_smoke_{ts}.log"
    
    logger = logging.getLogger("ui_smoke")
    logger.setLevel(logging.INFO)
    
    # Avoid duplicate handlers if setup is called twice
    if logger.handlers:
        for h in logger.handlers: logger.removeHandler(h)

    fh = logging.FileHandler(log_file, encoding="utf-8")
    fh.setFormatter(logging.Formatter("%(asctime)s [%(levelname)s] %(message)s"))
    
    sh = logging.StreamHandler(sys.stdout)
    sh.setFormatter(logging.Formatter("%(message)s")) # Console stays clean
    
    logger.addHandler(fh)
    logger.addHandler(sh)
    _LOG = logger
    _log(f"Logging initialized: {log_file}")
    return log_file

def _log(msg: str, level: str = "info"):
    if _LOG:
        getattr(_LOG, level.lower())(msg)
    else:
        print(msg, flush=True)

class SelfHealer:
    """Dynamically learns and apply patches for UI inconsistencies."""
    _FILE = Path("mcp/auto_test/discovery/patches.json")
    _PATCHES: Dict[str, str] = {}

    @classmethod
    def load(cls):
        try:
            if cls._FILE.exists():
                cls._PATCHES = json.loads(cls._FILE.read_text(encoding="utf-8"))
        except Exception:
            cls._PATCHES = {}

    @classmethod
    def save(cls):
        try:
            cls._FILE.parent.mkdir(parents=True, exist_ok=True)
            cls._FILE.write_text(json.dumps(cls._PATCHES, ensure_ascii=False, indent=2), encoding="utf-8")
        except Exception:
            pass

    @classmethod
    def apply(cls, text: Optional[str]) -> Optional[str]:
        if text is None: return None
        v = text
        for typo, fixed in cls._PATCHES.items():
            if typo in v:
                v = v.replace(typo, fixed)
        return v

    @classmethod
    def learn(cls, original: str, detected: str):
        if not original or not detected or original == detected: return
        common = set(original) & set(detected)
        if len(common) >= min(len(original), len(detected)) // 2:
             if original not in cls._PATCHES:
                 _log(f"  [self-heal] Learned mapping: {original} -> {detected}")
                 cls._PATCHES[original] = detected
                 cls.save()

try:
    from playwright.sync_api import Browser, Page, sync_playwright
except ModuleNotFoundError:  # pragma: no cover
    Browser = object  # type: ignore[assignment]
    Page = object  # type: ignore[assignment]
    sync_playwright = None  # type: ignore[assignment]

try:
    sys.stdout.reconfigure(encoding="utf-8")  # type: ignore[attr-defined]
except Exception:
    pass

try:
    _HERE = Path(__file__).resolve()
    _REPO_ROOT = _HERE.parents[2]  # .../f-order
    if str(_REPO_ROOT) not in sys.path:
        sys.path.insert(0, str(_REPO_ROOT))
except Exception:
    pass

from mcp.auto_test.toon_codec import load_data, save_data

@dataclass(frozen=True)
class RunConfig:
    base_url_override: Optional[str]
    headless: bool
    out_dir: Path
    selectors_path: Optional[Path]
    max_steps_per_sheet: int
    login_url: Optional[str]
    login_account: Optional[str]
    login_password: Optional[str]
    login_button_text: str
    resolve_wildcard_urls: bool
    post_login_landing_url: Optional[str]
    skip_login_sheet_after_login: bool
    abort_on_redirect_to_login: bool
    check_login_items_first: bool
    step_timeout_ms: int
    step_retries: int
    verbose_steps: bool
    ai_picolm: bool
    ai_picolm_verbose: bool
    ai_llamacpp: bool
    ai_llamacpp_verbose: bool
    ai_bedrock: bool
    ai_bedrock_model_id: Optional[str]
    ai_bedrock_region: Optional[str]
    ai_always: bool
    ai_picolm_batch: bool
    login_run_scenarios: bool
    login_negative_password: Optional[str]
    preserve_session_after_login: bool
    highlight_steps: bool
    highlight_ms: int
    ai_wait_badge: bool
    step_screenshots: bool
    ai_google: bool
    ai_google_model_id: Optional[str]
    ai_openai: bool
    ai_openai_model_id: Optional[str]
    viewport_width: int
    viewport_height: int
    is_mobile: bool

def _norm_str(v: Any) -> Optional[str]:
    if v is None: return None
    if isinstance(v, str):
        s = v.strip()
        return s if s else None
    return str(v).strip() or None

def _env_truthy(raw: Optional[str]) -> bool:
    if raw is None: return False
    return raw.strip().lower() in ("1", "true", "yes", "on", "y")

def _apply_base_override(url: str, override: Optional[str]) -> str:
    if not override: return url
    try:
        from urllib.parse import urlparse, urlunparse
        u = urlparse(url)
        o = urlparse(override)
        if not u.scheme or not u.netloc: return url
        return urlunparse((o.scheme or u.scheme, o.netloc, u.path, u.params, u.query, u.fragment))
    except Exception: return url

def _read_selectors(path: Optional[Path]) -> dict[str, Any]:
    if path is None or not path.exists(): return {}
    if path.suffix.lower() in (".json", ".toon"):
        data = load_data(path)
        return data if isinstance(data, dict) else {}
    try:
        text = path.read_text(encoding="utf-8")
        import yaml  # type: ignore
        data = yaml.safe_load(text)
        return data if isinstance(data, dict) else {}
    except Exception:
        raise RuntimeError(f"Failed to load selectors mapping at {path}.")

def _url_targets_login_page(url: str, login_url: Optional[str]) -> bool:
    try:
        from urllib.parse import urlparse
        u = urlparse(url or "")
        path = (u.path or "").lower()
        if "/login" in path: return True
        if login_url:
            lu = urlparse(login_url)
            if (u.netloc or "").lower() == (lu.netloc or "").lower():
                if path.rstrip("/") == (lu.path or "").lower().rstrip("/"): return True
    except Exception: pass
    return False

def _goto_and_capture(page: Page, url: str, png_path: Path) -> dict[str, Any]:
    result: dict[str, Any] = {"url": url, "ok": False, "title": None, "error": None, "screenshot": str(png_path)}
    try:
        page.goto(url, wait_until="domcontentloaded", timeout=60_000)
        try:
            page.wait_for_load_state("networkidle", timeout=10_000)
        except Exception: pass
        if "/login" in (page.url or "") and "/login" not in url:
            result["title"] = page.title()
            result["error"] = f"redirected_to_login: {page.url}"
            try:
                png_path.parent.mkdir(parents=True, exist_ok=True)
                page.screenshot(path=str(png_path), full_page=True)
            except Exception: pass
            return result
        result["title"] = page.title()
        png_path.parent.mkdir(parents=True, exist_ok=True)
        page.screenshot(path=str(png_path), full_page=True)
        result["ok"] = True
    except Exception as e:
        result["error"] = str(e)
        try:
            png_path.parent.mkdir(parents=True, exist_ok=True)
            page.screenshot(path=str(png_path), full_page=True)
        except Exception: pass
    return result

def _write_html(page: Page, path: Path) -> None:
    try:
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text(page.content(), encoding="utf-8")
    except Exception: pass

def _login_if_configured(page: Page, cfg: RunConfig) -> dict[str, Any]:
    if not (cfg.login_url and cfg.login_account and cfg.login_password):
        return {"attempted": False}
    res: dict[str, Any] = {"attempted": True, "ok": False, "url": cfg.login_url, "final_url": None, "error": None}
    try:
        _log(f"  [login] Navigating to {cfg.login_url}")
        page.goto(cfg.login_url, wait_until="domcontentloaded", timeout=60_000)
        try: page.wait_for_load_state("networkidle", timeout=30_000)
        except Exception: pass
        account_loc = page.locator('input[name="account_name"]').first
        if account_loc.count() == 0:
            for key in ("ログインID", "アカウント", "account_name"):
                loc = page.get_by_label(key)
                if loc.count() > 0: account_loc = loc.first; break
                loc = page.get_by_placeholder(key)
                if loc.count() > 0: account_loc = loc.first; break
        _log(f"  [login] Filling account: {cfg.login_account}")
        account_loc.fill(cfg.login_account)
        pass_loc = page.locator('input[name="password"]').first
        if pass_loc.count() == 0: pass_loc = page.locator('input[type="password"]').first
        if pass_loc.count() == 0:
            for key in ("パスワード", "password"):
                loc = page.get_by_label(key)
                if loc.count() > 0: pass_loc = loc.first; break
                loc = page.get_by_placeholder(key)
                if loc.count() > 0: pass_loc = loc.first; break
        pass_loc.fill(cfg.login_password)
        btn = page.get_by_role("button", name=cfg.login_button_text)
        if btn.count() == 0: btn = page.get_by_role("button", name=re.compile(cfg.login_button_text))
        _log(f"  [login] Submitting with button: {cfg.login_button_text}")
        btn.first.click()
        page.wait_for_load_state("domcontentloaded", timeout=60_000)
        try: page.wait_for_load_state("networkidle", timeout=30_000)
        except Exception: pass
        res["final_url"] = page.url
        _log(f"  [login] Final URL after submit: {page.url}")
        if "/login" in (page.url or ""):
             try: page.screenshot(path=str(cfg.out_dir / "screenshots" / "login_after_submit.png"), full_page=True)
             except Exception: pass
             raise RuntimeError("Login did not leave /login (credentials invalid or session not accepted).")
        if cfg.post_login_landing_url:
            _log(f"  [login] Navigating to post-login landing: {cfg.post_login_landing_url}")
            page.goto(cfg.post_login_landing_url, wait_until="domcontentloaded", timeout=60_000)
            try: page.wait_for_load_state("networkidle", timeout=30_000)
            except Exception: pass
            res["final_url"] = page.url
        res["ok"] = True
        _log("  [login] Success!")
    except Exception as e:
        _log(f"  [login] Failed: {e}", "error")
        res["error"] = str(e)
    return res

def _discover_links(page: Page) -> set[str]:
    hrefs: set[str] = set()
    try:
        page.wait_for_load_state("domcontentloaded", timeout=30_000)
        try:
            toggles = ["メニューを開く", "サイドメニュー", "サイトメニュー", "Menu", "Sidebar", "Toggle", "fa-bars"]
            for t in toggles:
                btn = page.get_by_label(t, exact=False).or_(page.get_by_text(t, exact=False)).or_(page.locator(f".{t}")).first
                if btn.count() > 0 and btn.is_visible():
                    expanded = btn.get_attribute("aria-expanded")
                    if expanded == "false":
                        btn.click(timeout=2000)
                        page.wait_for_timeout(800)
            expanders = page.locator("a:has(i.fa-chevron-left), a:has(i.fa-chevron-right), a:has(i.fa-angle-left), li.has-treeview > a").all()
            for exp in expanders:
                try:
                    if exp.is_visible(): exp.click(timeout=1000); page.wait_for_timeout(300)
                except Exception: continue
        except Exception: pass
        for _ in range(3):
            items = page.eval_on_selector_all("a[href]", "els => els.map(e => e.getAttribute('href'))")
            for h in items or []:
                if isinstance(h, str) and h.strip() and not h.startswith(("javascript:", "#")): hrefs.add(h.strip())
            page.evaluate("window.scrollBy(0, 800)"); page.wait_for_timeout(300)
    except Exception: pass
    try:
        data_urls = page.eval_on_selector_all("[data-url]", "els => els.map(e => e.getAttribute('data-url'))")
        for u in data_urls or []:
            if isinstance(u, str) and u.strip(): hrefs.add(u.strip())
    except Exception: pass
    try:
        from urllib.parse import urljoin
        base = page.url
        for h in hrefs:
            abs_url = urljoin(base, h)
            _GLOBAL_DISCOVERED_LINKS.add(abs_url)
    except Exception: pass
    return _GLOBAL_DISCOVERED_LINKS

def _wildcard_to_regex(url_with_stars: str) -> re.Pattern:
    escaped = re.escape(url_with_stars)
    escaped = re.sub(r"(\\\*)+", r".+", escaped)
    return re.compile("^" + escaped + "$")

def _resolve_wildcard_url(url: str, discovered: Optional[set[str]] = None) -> Optional[str]:
    if "*" not in url: return url
    pool = (discovered or set()) | _GLOBAL_DISCOVERED_LINKS
    rx = _wildcard_to_regex(url)
    matches = [u for u in pool if rx.match(u)]
    if not matches:
        prefix = url.split("*", 1)[0]
        matches = [u for u in pool if u.startswith(prefix)]
    if not matches: return None
    matches.sort(key=len)
    _log(f"  [wildcard] Resolved {url} -> {matches[0]}")
    return matches[0]

def _explore_with_ai_to_solve_wildcard(page: Page, pattern: str, ai_cfg: dict):
    _log(f"  [ai-discovery] Searching for: {pattern}")
    try:
        _show_ai_wait_badge(page, label=f"Exploring: {pattern}")
        dummy_step = {"procedure": f"'{pattern}' に一致するリンクを探してクリックしてください", "check_item": pattern}
        decision = _interpret_step_ai(ai_cfg=ai_cfg, step=dummy_step, page=page)
        if decision.action == "click" and decision.locator:
            _, loc = _locators_from_ai(page, [decision.locator])[0]
            loc.first.click(timeout=5000)
            page.wait_for_load_state("domcontentloaded", timeout=5000)
    except Exception as e: _log(f"  [ai-discovery] Failed: {e}", "error")

def _expected_kind(expected: Optional[str]) -> str:
    if not expected: return "unknown"
    if "選択されている" in expected: return "selected"
    if "表示" in expected: return "visible"
    if "遷移" in expected: return "navigate"
    if "入力" in expected: return "fillable"
    if "押下" in expected or "クリック" in expected: return "clickable"
    return "unknown"

def _extract_command_target_text(step: dict[str, Any]) -> Optional[str]:
    proc = _norm_str(step.get("procedure")) or ""
    chk = _norm_str(step.get("check_item")) or ""
    text = proc or chk
    if not text: return None
    m = re.search(r"(.+?)(?:を)?(?:選択|押下|クリック)", text)
    if m:
        t = (m.group(1) or "").strip(" 　")
        t = re.sub(r"(を再度|再度)$", "", t).strip(" 　")
        t = re.sub(r"(入力欄|テキストボックス|アイコン|ボタン|チェックボックス)$", "", t).strip(" 　")
        return t or None
    return None

def _looks_like_command_phrase(step: dict[str, Any]) -> bool:
    proc = _norm_str(step.get("procedure")) or ""
    chk = _norm_str(step.get("check_item")) or ""
    text = f"{proc} {chk}".strip()
    if not text: return False
    if any(k in text for k in ("選択", "クリック", "押下", "サイトメニューを", "サイドメニューを")): return True
    return _extract_command_target_text(step) is not None

def _infer_command_intent_with_ai(*, page: Page, step: dict[str, Any], ai_cfg: Optional[dict[str, Any]]) -> Optional[str]:
    if not ai_cfg: return None
    try:
        d = _interpret_step_ai(ai_cfg=ai_cfg, step=step, page=page)
        act = str(d.action or "").strip().lower()
        if act == "click": return "click"
        if act == "fill": return "fillable"
        if act == "assert_url_contains": return "navigate"
        if act == "assert_visible": return "visible"
    except Exception: pass
    return None

def _try_run_command_phrase(page: Page, step: dict[str, Any], res: dict[str, Any], *, expected: Optional[str], intent_hint: Optional[str] = None) -> bool:
    proc = _norm_str(step.get("procedure")) or ""
    chk = _norm_str(step.get("check_item")) or ""
    text = f"{proc} {chk}".strip()
    if not text: return False
    wants_click = any(k in proc for k in ("選択", "クリック", "押下"))
    wants_visible = bool(expected and "表示" in expected)
    wants_fillable = bool(expected and ("文字入力" in expected or "入力ができる" in expected))
    if intent_hint == "click": wants_click = True
    elif intent_hint == "fillable": wants_fillable = True; wants_click = False
    elif intent_hint in ("visible", "navigate"): wants_visible = True

    try:
        if any(w in text for w in ("閉じる", "隠す", "collapse")):
            btn = page.locator('[aria-label*="メニュー"], [aria-label*="sidebar"], .fa-chevron-left, .sidebar-toggle').first
            if btn.count() > 0:
                 if wants_click: btn.click(timeout=5000)
                 else: btn.wait_for(state="visible", timeout=5000)
                 res["result"] = "pass"; return True
        if any(w in text for w in ("開く", "表示", "expand", "サイドメニューを", "サイトメニューを")):
            btn = page.locator('[aria-label*="メニュー"], [aria-label*="sidebar"], .fa-chevron-right, .fa-bars, .sidebar-toggle').first
            if btn.count() > 0:
                 if wants_click: btn.click(timeout=5000)
                 else: btn.wait_for(state="visible", timeout=5000)
                 res["result"] = "pass"; return True
    except Exception: pass

    target = _extract_command_target_text(step)
    if not target: return False
    try:
        if is_login_submit_phrase := ("ログイン" in target and ("/login" in page.url)):
            submit = page.locator('button[type="submit"], button:has-text("ログイン"), #loginBtn').first
            submit.click(timeout=5000); res["result"] = "pass"; return True
        if wants_fillable:
            input_loc = page.get_by_label(target, exact=False).or_(page.get_by_placeholder(target, exact=False)).or_(page.get_by_role("textbox", name=target, exact=False)).first
            test_value = _norm_str(step.get("input_value")) or "test123"
            try: input_loc.fill(test_value, timeout=5000)
            except Exception: input_loc.locator("input, textarea").first.fill(test_value, timeout=5000)
            res["result"] = "pass"; return True
        cand = page.get_by_role("button", name=target, exact=False).or_(page.get_by_role("link", name=target, exact=False)).or_(page.get_by_text(target, exact=False)).first
        if wants_visible: cand.wait_for(state="visible", timeout=5000)
        else: cand.click(timeout=5000)
        res["result"] = "pass"; return True
    except Exception: return False

def _pick_locator(page: Page, sheet: str, step: dict[str, Any], selectors: dict[str, Any]):
    check_item = _norm_str(step.get("check_item"))
    patched = SelfHealer.apply(check_item)
    if not patched: return None
    if isinstance(selectors.get(sheet), dict) and isinstance(selectors[sheet].get(patched), str):
        sel = selectors[sheet][patched]
        if sel.startswith("role="):
            m = re.match(r"^role=(?P<role>\w+)\s+name=(?P<name>.+)$", sel)
            if m: return page.get_by_role(m.group("role"), name=m.group("name"))
        return page.locator(sel)
    element = _norm_str(step.get("element"))
    if element and ("ボタン" in element or "button" in element.lower()):
        return page.get_by_role("button", name=patched)
    if element and ("入力" in element or "input" in element.lower()):
        return page.get_by_label(patched).or_(page.get_by_placeholder(patched)).or_(page.get_by_role("textbox", name=patched))
    return page.get_by_text(patched, exact=False)

def _locator_from_ai(page: Page, locator: dict[str, Any]):
    if "kind" not in locator:
        if locator.get("css"): locator = {"kind": "css", "selector": locator.get("css")}
        elif locator.get("selector"): locator = {"kind": "css", "selector": locator.get("selector")}
        elif locator.get("check_item"): locator = {"kind": "text", "text": locator.get("check_item"), "exact": True}
    kind = locator.get("kind")
    if kind == "role":
        return page.get_by_role(locator.get("role"), name=locator.get("name") or locator.get("value"))
    if kind == "label":
        t = locator.get("text")
        if t == "パスワード": return page.locator('input[type="password"]').first
        return page.get_by_label(t).or_(page.get_by_text(t, exact=False))
    if kind == "placeholder": return page.get_by_placeholder(locator.get("text") or locator.get("value"))
    if kind == "text":
        txt = locator.get("text") or locator.get("value")
        if not locator.get("exact") and any(c in (txt or "") for c in "~～〜"):
             import re as pyre
             pattern = pyre.sub(r'[~～〜]', '[~～〜]', txt or "")
             return page.get_by_text(pyre.compile(pattern, pyre.IGNORECASE), exact=False)
        return page.get_by_text(txt, exact=bool(locator.get("exact")))
    if kind == "css": return page.locator(locator.get("selector") or locator.get("css"))
    return None

def _locators_from_ai(page: Page, locators: list[dict[str, Any]]):
    out = []
    for loc in locators:
        if isinstance(loc, dict):
            pw = _locator_from_ai(page, loc)
            if pw: out.append((loc, pw))
    return out

def _highlight_locator(page: Page, locator: Any, *, label: str, duration_ms: int, color: str = "#ff3b30") -> None:
    try:
        loc = locator.first if hasattr(locator, "first") else locator
        loc.scroll_into_view_if_needed(timeout=2000)
        h = loc.element_handle(timeout=500)
        if not h: return
        page.evaluate("""([el, p]) => {
            const b = el.getBoundingClientRect();
            const id = "__ui_smoke_highlight__";
            const old = document.getElementById(id); if (old) old.remove();
            const ov = document.createElement("div");
            ov.id = id; ov.style.position = "fixed"; ov.style.left = (b.left-4)+"px"; ov.style.top = (b.top-4)+"px";
            ov.style.width = (b.width+8)+"px"; ov.style.height = (b.height+8)+"px";
            ov.style.border = "8px solid " + p.color; ov.style.zIndex = "2147483647"; ov.style.pointerEvents = "none";
            const t = document.createElement("div"); t.textContent = p.label; t.style.position = "absolute"; t.style.top = "-30px"; t.style.background = p.color; t.style.color = "white"; t.style.padding = "2px 6px";
            ov.appendChild(t); document.body.appendChild(ov);
            if (p.ms > 0) setTimeout(() => ov.remove(), p.ms);
        }""", [h, {"label": label[:100], "ms": duration_ms, "color": color}])
    except Exception: pass

def _show_ai_wait_badge(page: Page, *, label: str) -> None:
    try:
        page.evaluate("""(p) => {
            const id = "__ui_smoke_ai_wait__";
            const old = document.getElementById(id); if (old) old.remove();
            const b = document.createElement("div");
            b.id = id; b.setAttribute("aria-hidden", "true"); b.style.userSelect = "none";
            b.style.position = "fixed"; b.style.right = "20px"; b.style.top = "20px"; b.style.zIndex = "2147483647";
            b.style.padding = "10px 18px"; b.style.borderRadius = "30px"; b.style.background = "rgba(0,123,255,0.85)";
            b.style.color = "#fff"; b.style.font = "bold 13px sans-serif"; b.style.pointerEvents = "none";
            b.textContent = "🤖 AI: " + p.label; document.body.appendChild(b);
        }""", {"label": label[:50]})
    except Exception: pass

def _hide_ai_wait_badge(page: Page) -> None:
    try: page.evaluate("document.getElementById('__ui_smoke_ai_wait__')?.remove()")
    except Exception: pass

def _interpret_step_ai(*, ai_cfg: dict[str, Any], step: dict[str, Any], page: Page, image_path: Optional[Path] = None):
    prov = str(ai_cfg.get("provider") or "bedrock").lower()
    page_url = page.url
    try: page_text = page.inner_text("body")
    except Exception: page_text = ""
    try: ax_tree = page.accessibility.snapshot()
    except Exception: ax_tree = None

    if prov == "picolm":
        from mcp.auto_test.ai_picolm import interpret_step_with_picolm
        return interpret_step_with_picolm(step=step, page_url=page_url, page_text=page_text, verbose=bool(ai_cfg.get("picolm_verbose")))
    if prov == "llamacpp":
        from mcp.auto_test.ai_llamacpp import interpret_step_with_llamacpp
        return interpret_step_with_llamacpp(step=step, page_url=page_url, page_text=page_text, verbose=bool(ai_cfg.get("llamacpp_verbose")))
    if prov == "google":
        from mcp.auto_test.ai_google import interpret_step_with_google
        return interpret_step_with_google(step=step, page_url=page_url, page_text=page_text, model_id=ai_cfg["model_id"], image_path=image_path, ax_tree=ax_tree)
    if prov == "openai":
        from mcp.auto_test.ai_openai import interpret_step_with_openai
        return interpret_step_with_openai(step=step, page_url=page_url, page_text=page_text, model_id=ai_cfg["model_id"], image_path=image_path, ax_tree=ax_tree)
    
    from mcp.auto_test.ai_bedrock import interpret_step_with_bedrock
    return interpret_step_with_bedrock(step=step, page_url=page_url, page_text=page_text, model_id=ai_cfg["model_id"], region=ai_cfg.get("region"), image_path=image_path, ax_tree=ax_tree)

def _run_step_assertion(page: Page, sheet: str, step: dict[str, Any], selectors: dict[str, Any]) -> dict[str, Any]:
    check_item = _norm_str(step.get("check_item"))
    expected = _norm_str(step.get("expected"))
    procedure = _norm_str(step.get("procedure"))
    check_location = _norm_str(step.get("check_location")) or ""
    element = _norm_str(step.get("element")) or ""
    kind = _expected_kind(expected)
    step_id = f"{step.get('major_no')}.{step.get('middle_no')}.{step.get('step_no')}"
    hl_on = bool(getattr(_run_step_assertion, "_highlight_steps", False))
    wait_badge_on = bool(getattr(_run_step_assertion, "_ai_wait_badge", False))
    ai_cfg = _GLOBAL_AI_CFG

    res: dict[str, Any] = {
        "id": step_id, "major_no": step.get("major_no"), "middle_no": step.get("middle_no"), "step_no": step.get("step_no"),
        "procedure": procedure, "check_location": check_location, "element": element, "check_item": check_item, "expected": expected,
        "input_value_expected": _norm_str(step.get("input_value")), "output_value_expected": _norm_str(step.get("output_value")),
        "actual_input_value": None, "actual_output_value": None, "screen_url_from": page.url, "screen_url_to": page.url,
        "test_goal": { "en": { "success": f"Satisfied: {expected}", "fail": f"NOT Satisfied: {expected}" }, "ja": { "success": f"満たす: {expected}", "fail": f"満たさない: {expected}" } },
        "ai_tokens": { "input": 0, "output": 0, "input_estimate": 0, "output_estimate": 0 }, "result": "skipped", "error": None, "step_screenshot": None,
    }
    if (check_item is None or check_item in ("-", "ー", "—")) and not procedure: return res

    ai_always = bool(ai_cfg and ai_cfg.get("always"))
    if (check_item is None or check_item in ("-", "ー", "—")) and not procedure: return res

    ai_always = bool(ai_cfg and ai_cfg.get("always"))
    locator = None; candidate_pws = []
    
    for attempt in range(max(1, 1 + getattr(cfg_step_retries_from_step, "_retries", 1))):
        try:
            if attempt > 0:
                _log(f"  [scroll] Step {step_id} retry {attempt}...")
                page.evaluate("window.scrollBy(0, 500)"); page.wait_for_timeout(800)

            if ai_always:
                if wait_badge_on: _show_ai_wait_badge(page, label=f"{step_id} {check_item or ''}")
                _log(f"[debug-ai] {sheet} {step_id} Attempt {attempt} interpretation...")
                tmp_shot = Path(f"mcp/auto_test/out/ai_vision_{step_id.replace('.','_')}_a{attempt}.png")
                try: 
                    page.evaluate("document.getElementById('__ui_smoke_highlight__')?.remove()")
                    page.screenshot(path=str(tmp_shot), timeout=5000)
                except Exception: tmp_shot = None
                decision = _interpret_step_ai(ai_cfg=ai_cfg, step=step, page=page, image_path=tmp_shot)
                res["ai_tokens"]["input"] += int(decision.input_tokens or 0)
                res["ai_tokens"]["output"] += int(decision.output_tokens or 0)
                candidates = decision.locators or ([decision.locator] if decision.locator else [])
                candidate_pws = [pw for _raw, pw in _locators_from_ai(page, candidates)]
                locator = candidate_pws[0] if candidate_pws else None
                if decision.action == "fill": kind = "fillable"
                elif decision.action == "assert_visible": kind = "visible"
                elif decision.action == "click": kind = "clickable"
                elif decision.action == "assert_url_contains": kind = "navigate"

            if locator is None:
                if check_item and ("ブラウザタイトル" in check_location or "サイトタイトル" in element):
                     t = page.title(); res["actual_output_value"] = t
                     if (check_item or "").replace("~","～") in t.replace("~","～"): res["result"] = "pass"; return res
                if not locator:
                     if _try_run_command_phrase(page, step, res, expected=expected): return res
                if not locator: locator = _pick_locator(page, sheet, step, selectors)

            if locator is None: continue

            locs = candidate_pws or [locator]
            success = False; err = "no_locator_matched"
            for cand in locs:
                try:
                    cand.first.wait_for(state="visible", timeout=5000)
                    if hl_on: _highlight_locator(page, cand.first, label=f"{step_id} {check_item or ''}", duration_ms=0, color=("#007bff" if ai_always else "#ff0000"))
                    if kind == "visible": res["result"] = "pass"; success = True; break
                    elif kind == "clickable": cand.first.click(timeout=5000); res["result"] = "pass"; success = True; break
                    elif kind == "fillable":
                        val = _norm_str(step.get("input_value")) or "test"
                        try: cand.first.fill(val, timeout=5000)
                        except Exception: cand.locator("input, textarea").first.fill(val, timeout=5000)
                        res["result"] = "pass"; success = True; break
                    elif kind == "navigate": cand.first.click(timeout=5000); page.wait_for_load_state("domcontentloaded", timeout=5000); res["result"] = "pass"; success = True; break
                except Exception as e: err = str(e)
            
            if success: _hide_ai_wait_badge(page); break
            else: res["result"] = "fail"; res["error"] = err
        except Exception as e: res["result"] = "fail"; res["error"] = str(e)

    if res["result"] == "pass" and ai_cfg and (ai_always or (expected and ("閉" in expected or "開" in expected))):
         try:
            page.wait_for_timeout(500)
            _interpret_step_ai(ai_cfg=ai_cfg, step={"procedure": f"Verify goal: '{expected}'"}, page=page)
         except Exception: pass
    if getattr(_run_step_assertion, "_resolve_wildcards", False):
        try: _discover_links(page)
        except Exception: pass
    res["screen_url_to"] = page.url
    return res

def cfg_step_timeout_ms_from_step(step: dict[str, Any]) -> int:
    return getattr(cfg_step_timeout_ms_from_step, "_timeout_ms", 10000)

def cfg_step_retries_from_step(step: dict[str, Any]) -> int:
    return getattr(cfg_step_retries_from_step, "_retries", 1)

def _summarize_run(navigation_ok: bool, step_results: list[dict[str, Any]]) -> dict[str, Any]:
    passed = sum(1 for r in step_results if r.get("result") == "pass")
    failed = sum(1 for r in step_results if r.get("result") == "fail")
    skipped = sum(1 for r in step_results if r.get("result") == "skipped")
    return { "OK_or_NG": "OK" if (navigation_ok and failed == 0) else "NG", "passed": passed, "failed": failed, "skipped": skipped, "total_checked": passed+failed+skipped }

def _print_step_result_verbose(sheet: str, r: dict[str, Any]) -> None:
    _log(f"[step] {sheet} {r.get('id')} {r.get('result')} {r.get('error') or ''}")

def run(smoke_json: Path, cfg: RunConfig) -> dict[str, Any]:
    _setup_logging(cfg.out_dir)
    if not sync_playwright: raise RuntimeError("Playwright missing")
    payload = load_data(smoke_json); steps = payload.get("steps", [])
    selectors = _read_selectors(cfg.selectors_path)
    groups = {}
    for s in steps:
        sheet = _norm_str(s.get("sheet_name")) or "sheet"; url = _norm_str(s.get("url"))
        if url: groups.setdefault((sheet, _apply_base_override(url, cfg.base_url_override)), []).append(s)
    
    report = {"runs": []}
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=cfg.headless)
        _log(f"[browser] Launching with viewport {cfg.viewport_width}x{cfg.viewport_height} (mobile={cfg.is_mobile})")
        context = browser.new_context(viewport={"width": cfg.viewport_width, "height": cfg.viewport_height}, ignore_https_errors=True)
        def _on_con(msg): 
            if "AI is thinking" not in msg.text: _log(f"  [browser] {msg.type}: {msg.text}")
        context.on("page", lambda p: p.on("console", _on_con))
        
        setattr(cfg_step_retries_from_step, "_retries", cfg.step_retries)
        setattr(_run_step_assertion, "_highlight_steps", cfg.highlight_steps)
        setattr(_run_step_assertion, "_ai_wait_badge", cfg.ai_wait_badge)
        setattr(_run_step_assertion, "_resolve_wildcards", cfg.resolve_wildcard_urls)
        
        login_page = context.new_page()
        login_res = _login_if_configured(login_page, cfg)
        report["login"] = login_res
        
        if cfg.resolve_wildcard_urls and login_res.get("ok"): _discover_links(login_page)

        for (sheet, url), _steps in groups.items():
            if cfg.skip_login_sheet_after_login and login_res.get("ok") and "/login" in url: continue
            r_url = _resolve_wildcard_url(url) or url
            _log(f"[sheet] {sheet} -> {r_url}")
            page = context.new_page()
            nav = _goto_and_capture(page, r_url, cfg.out_dir / "screenshots" / f"{sheet}.png")
            step_results = []
            if nav.get("ok"):
                for step in _steps[:cfg.max_steps_per_sheet]:
                    res = _run_step_assertion(page, sheet, step, selectors)
                    step_results.append(res)
                    if cfg.verbose_steps: _print_step_result_verbose(sheet, res)
            summary = _summarize_run(nav.get("ok"), step_results)
            _log(f"[result] {sheet} {summary['OK_or_NG']} (pass={summary['passed']} fail={summary['failed']} skip={summary['skipped']})")
            report["runs"].append({"sheet_name": sheet, "url": r_url, "summary": summary, "step_results": step_results})
            page.close()
        browser.close()
    return report

def main():
    from mcp.auto_test.env_mcp import load_mcp_dotenv
    load_mcp_dotenv()
    ap = argparse.ArgumentParser()
    ap.add_argument("--json", type=Path, default=Path("mcp/auto_test/out/test_steps.toon"))
    ap.add_argument("--out", type=Path, default=Path("mcp/auto_test/out/ui_smoke_report.toon"))
    ap.add_argument("--base-url", type=str)
    ap.add_argument("--login-url", type=str)
    ap.add_argument("--login-account", type=str)
    ap.add_argument("--login-password", type=str)
    ap.add_argument("--login-button-text", default="ログイン")
    ap.add_argument("--post-login-url", type=str)
    ap.add_argument("--resolve-wildcards", action="store_true")
    ap.add_argument("--skip-login-sheet", action="store_true")
    ap.add_argument("--step-timeout-ms", type=int, default=10000)
    ap.add_argument("--step-retries", type=int, default=2)
    ap.add_argument("--verbose-steps", action="store_true")
    ap.add_argument("--ai-always", action="store_true")
    ap.add_argument("--ai-bedrock", action="store_true")
    ap.add_argument("--ai-google", action="store_true")
    ap.add_argument("--ai-google-model-id", default="gemini-2.0-flash")
    ap.add_argument("--ai-openai", action="store_true")
    ap.add_argument("--ai-openai-model-id", default="gpt-4o-mini")
    ap.add_argument("--ai-model-id", type=str)
    ap.add_argument("--ai-region", type=str)
    ap.add_argument("--highlight-steps", action="store_true")
    ap.add_argument("--highlight-ms", type=int, default=600)
    ap.add_argument("--step-screenshots", action="store_true")
    ap.add_argument("--max-steps-per-sheet", type=int, default=100)
    ap.add_argument("--headless", action="store_true")
    ap.add_argument("--viewport-width", type=int, default=1280)
    ap.add_argument("--viewport-height", type=int, default=720)
    ap.add_argument("--mobile", action="store_true")
    args = ap.parse_args()

    # Determine provider
    prov = (os.environ.get("LLM_PROVIDER") or "bedrock").strip().lower()
    if args.ai_google: prov = "google"
    elif args.ai_openai: prov = "openai"
    elif args.ai_bedrock: prov = "bedrock"
    
    # Determine model ID
    mid = args.ai_model_id
    if prov == "google": mid = mid or args.ai_google_model_id
    elif prov == "openai": mid = mid or args.ai_openai_model_id
    elif prov == "bedrock": mid = mid or os.environ.get("AWS_BEDROCK_MODEL_ID") or "us.anthropic.claude-sonnet-4-5-20250929-v1:0"

    cfg = RunConfig(
        base_url_override=args.base_url, headless=args.headless, out_dir=args.out.parent, selectors_path=None, 
        max_steps_per_sheet=args.max_steps_per_sheet, login_url=args.login_url, login_account=args.login_account, 
        login_password=args.login_password, login_button_text=args.login_button_text, resolve_wildcard_urls=args.resolve_wildcards, 
        post_login_landing_url=args.post_login_url, skip_login_sheet_after_login=args.skip_login_sheet, 
        abort_on_redirect_to_login=True, check_login_items_first=False, step_timeout_ms=args.step_timeout_ms, 
        step_retries=args.step_retries, verbose_steps=args.verbose_steps, ai_picolm=False, ai_picolm_verbose=False, 
        ai_llamacpp=False, ai_llamacpp_verbose=False, ai_bedrock=(prov=="bedrock"), ai_bedrock_model_id=mid, 
        ai_bedrock_region=args.ai_region, ai_always=args.ai_always, ai_picolm_batch=False, login_run_scenarios=False, 
        login_negative_password=None, preserve_session_after_login=True, highlight_steps=args.highlight_steps, 
        highlight_ms=args.highlight_ms, ai_wait_badge=True, step_screenshots=args.step_screenshots, 
        ai_google=(prov=="google"), ai_google_model_id=mid, ai_openai=(prov=="openai"), 
        ai_openai_model_id=mid, viewport_width=args.viewport_width, viewport_height=args.viewport_height, is_mobile=args.mobile
    )
    
    global _GLOBAL_AI_CFG
    _GLOBAL_AI_CFG = {"provider": prov, "model_id": mid, "region": cfg.ai_bedrock_region, "always": cfg.ai_always}
    _log(f"AI Config: provider={prov}, model={mid}, always={cfg.ai_always}")
    
    report = run(args.json, cfg)
    save_data(args.out, report)
    _log(f"Wrote {args.out} (sheets={len(report['runs'])})")
    return 0

if __name__ == "__main__": raise SystemExit(main())
