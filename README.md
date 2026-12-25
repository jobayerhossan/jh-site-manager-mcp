# JH Site Manager MCP

Open-source website maintenance and client management, by [Jobayer Hossan](https://jobayerhossan.com). This repository contains the Phase 0 MCP transport experiment and the Phase 1 Laravel/React workspace foundation in `application/`. It is not yet a production MCP integration.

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

## Phase 1 application foundation

Requirements: PHP 8.4 with Composer 2, Node.js 24 and npm, and MySQL/MariaDB for application data. Local automated tests default to an in-memory SQLite database; CI additionally exercises MariaDB. Do not run migrations against a client database.

```sh
cd application
composer install
cp .env.example .env
php artisan key:generate
npm ci
npm run build
composer ci:check
```

Configure the dedicated database privately in `.env` before running `php artisan migrate`. Create the first owner interactively with `php artisan site-manager:setup`; public registration is closed. Start the local app with `php artisan serve --host=127.0.0.1`. Never copy the private application directory or environment file into the public document root. Hosted deployment and OAuth integration are gated on later verification.

The [Phase 1 workflow](.github/workflows/phase1.yml) validates builds, formatting, static analysis, authorization tests, and database integration. See [project status](PROJECT_STATUS.md) for verified results and outstanding gates.

## Phase 2: client and website inventory

After migrating a dedicated local database and creating a trusted owner, switch to the desired workspace and use Clients and Websites in the navigation. Owner/administrator roles can add and edit records, including archiving via status. Developer/viewer roles remain read-only. Inventory stores website base URLs but does not contact them. Live monitoring will require a later explicit authorization and SSRF-safe transport gate.

For a fictional local demo, pass the ID of an existing verified local user:

```sh
cd application
php artisan site-manager:demo USER_ID
```

The command creates a separate workspace with five fictional clients and eight websites using reserved .test domains, rejects repeat creation for the same user, and is disabled outside local/testing. No real client data, network checks or default accounts are created.
