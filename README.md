# JH Site Manager MCP

Open-source website maintenance and client management, by [Jobayer Hossan](https://jobayerhossan.com). This repository currently contains a Phase 0 local transport proof of concept, not the production dashboard.

## Run the transport experiment

Requirements: PHP 8.2+ CLI and Python 3. No dependencies needed. Run:

```sh
php -l poc/router.php
python3 tests/test_poc.py
# XAMPP on macOS:
PHP_BIN=/Applications/XAMPP/xamppfiles/bin/php python3 tests/test_poc.py
```

Optional official SDK interoperability smoke test (Node.js required):

```sh
cd tests/sdk
npm ci
npm test
# Mac XAMPP: PHP_BIN=/Applications/XAMPP/xamppfiles/bin/php npm test
```

To manually run the experiment (from repository root):
```sh
export MCP_POC_TOKEN="$(openssl rand -hex 32)"
php -S 127.0.0.1:8765 -t poc poc/router.php
```
In a second terminal, using the same token, POST JSON-RPC to `http://127.0.0.1:8765/mcp` with Authorization Bearer, Content-Type application/json and Accept application/json, text/event-stream. Begin with initialize (2025-11-25), notifications/initialized and tools/list; call get_server_info with empty arguments.

This experimental handler is deliberately limited to PHP's loopback CLI server and uses a temporary bearer token, not OAuth. No production data or side effects. Do not deploy it publicly.

See [architecture](docs/architecture.md), [Hostinger feasibility](docs/hostinger-feasibility.md) and [status](PROJECT_STATUS.md).
