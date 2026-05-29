import asyncio
from playwright.async_api import async_playwright

async def run():
    async with async_playwright() as p:
        browser = await p.chromium.launch(headless=True)
        context = await browser.new_context(viewport={'width': 1920, 'height': 1080})
        page = await context.new_page()
        
        print("Navigating to login...")
        await page.goto("https://fuji-stg.order-miyell.jp/backend/fuji/login")
        # Use CORRECT login selectors for this site
        await page.fill('input#login_id, input[name="login_id"]', "fuji")
        await page.fill('input#password, input[name="password"]', "asconascon")
        await page.click('button[type="submit"], button:has-text("ログイン")')
        
        await page.wait_for_url("**/home", timeout=60000)
        print(f"Current URL: {page.url}")
        
        # Give JS time to expand sidebar if it auto-expands
        await page.wait_for_timeout(2000)
        
        print("Looking for sidebar toggle candidates...")
        # Focus on the left sidebar area
        candidates = await page.query_selector_all(".fa, .fas, .far, [class*='toggle'], [class*='menu'], button, a")
        found = False
        for el in candidates:
            try:
                html = await el.evaluate("el => el.outerHTML")
                # We are looking for the button (circle with arrow)
                if any(x in html for x in ["chevron", "angle", "sidebar-toggle", "fa-bars", "toggle"]):
                    print(f"Match found: {html}")
                    found = True
            except Exception:
                pass
        
        if not found:
            print("No matches found in common classes. Dumping body around matches...")
            # Dump a bit of the top header area
            header = await page.query_selector("header, .main-header, nav")
            if header:
                print(f"Header HTML: {await header.outer_html()}")
            
        await browser.close()

if __name__ == "__main__":
    asyncio.run(run())
