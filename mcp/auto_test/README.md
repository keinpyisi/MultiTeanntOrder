# Test sheet auto-runner (xlsm)

This folder contains a small toolchain to **parse** the Excel-based test format sheet (`.xlsm`) and **run basic automation**.

## What it does now

- Parses numbered sheets like `1_...`, `2_...` by locating the header row via the **`PC/SP`** column marker.
- Extracts:
  - Per-sheet meta (page name, URL)
  - Step rows (A..O) into normalized JSON
- Runs a simple **UI smoke** pass:
  - Navigates to each sheet’s URL
  - Saves a full-page screenshot as evidence
  - Outputs a JSON report

## Setup

From repo root:

```bash
python -m pip install -r mcp/auto_test/requirements.txt
python -m playwright install
```

## Parse the sheet

```bash
python mcp/auto_test/parse_test_sheet.py "mcp/販促物発注システム試験項目書_ver.1.1.xlsm" -o mcp/auto_test/out/test_steps.toon
```

## Run UI smoke (navigation + screenshots)

```bash
python mcp/auto_test/run_ui_smoke.py --json mcp/auto_test/out/test_steps.toon --out mcp/auto_test/out/ui_smoke_report.toon
```

## Login (headed by default)

By default the runner is **headed** (visible browser). Use `--headless` only when needed.

Example (fuji tenant):

```bash
python mcp/auto_test/run_ui_smoke.py ^
  --login-url "https://fuji-stg.order-miyell.jp/backend/fuji/login" ^
  --login-account fuji ^
  --login-password asconascon
```

## Generate selectors template for all sheets

This creates `mcp/auto_test/selectors.toon` for **all numbered sheets**, pre-filled with best-effort `role=... name=...` guesses based on the sheet’s “部品/確認項目” text.

```bash
python mcp/auto_test/generate_selectors_template.py --json mcp/auto_test/out/test_steps.toon --out mcp/auto_test/selectors.toon
```

Then run with:

```bash
python mcp/auto_test/run_ui_smoke.py --selectors mcp/auto_test/selectors.toon
```

Headless mode:

```bash
python mcp/auto_test/run_ui_smoke.py --headless
```

Limit step assertions per sheet (default: 50):

```bash
python mcp/auto_test/run_ui_smoke.py --max-steps-per-sheet 100
```

Base URL override (keep paths from the sheet but swap host):

```bash
python mcp/auto_test/run_ui_smoke.py --base-url https://fuji-stg.order-miyell.jp
```

## Next step (to make it “fully automatic”)

The runner now does **best-effort step-level checks** (role/label/placeholder/text based),
but for stability you should provide selectors via one of:

- A dedicated **selector column** (recommended), or
- A mapping file `selectors.toon` / `selectors.json` / `selectors.yml` keyed by `sheet_name -> check_item -> selector`.

### Selectors mapping format

Example `selectors.json` (same structure also works in `selectors.toon`):

```json
{
  "1_ログイン": {
    "ログイン": "role=button name=ログイン",
    "ログインID": "input[name=\"login_id\"]",
    "パスワード": "input[name=\"password\"]"
  }
}
```

Run with:

```bash
python mcp/auto_test/run_ui_smoke.py --selectors mcp/auto_test/selectors.toon
```

## AI Step Interpretation (Google Gemini / Antigravity)

To use Google Gemini models for step interpretation (e.g. automatically finding locators when they aren't pre-defined):

1. Set `GOOGLE_API_KEY` in `mcp/.env`.
2. Run with `--ai-google`:

```bash
python mcp/auto_test/run_ui_smoke.py --ai-google --ai-google-model-id gemini-1.5-flash --ai-always
```

The `--ai-always` flag forces the AI to interpret every step. Without it, the AI is only used as a fallback when heuristics fail.

## AI Step Interpretation (OpenAI / ChatGPT)

To use OpenAI models for step interpretation:

1. Set `OPENAI_API_KEY` in `mcp/.env`.
2. Run with `--ai-openai`:

```bash
python mcp/auto_test/run_ui_smoke.py --ai-openai --ai-openai-model-id gpt-4o-mini --ai-always
```

