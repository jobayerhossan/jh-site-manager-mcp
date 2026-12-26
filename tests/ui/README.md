# Isolated UI regression
Build the app and install locked application dependencies. Use a compatible Node/Playwright and Chrome/Chromium installation. Run from repository root:
```sh
JH_PLAYWRIGHT_MODULE=/absolute/path/to/playwright \
JH_UI_CHROME_CHANNEL=chrome \
JH_UI_SCREENSHOTS=/tmp/jh-site-manager-ui-qa \
python3 tests/ui/run.py
```
Optional JH_AXE_SCRIPT points to an installed axe-core axe.min.js; this reports violations for desktop pages without treating the audit as accessibility certification. The runner creates disposable SQLite state and a random password, binds loopback only, takes screenshots and checks HTTP responses, headings, horizontal page overflow and JavaScript runtime exceptions.
