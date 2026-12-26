# JH Site Manager MCP

Open-source website maintenance and client management, by [Jobayer Hossan](https://jobayerhossan.com). This repository contains the Phase 0 MCP transport experiment and the Laravel/React workspace foundation, client and website inventory, authorized monitoring, WordPress connector, maintenance workflows and local MCP authorization/approval in `application/`. It is not yet a production MCP integration.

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

After migrating a dedicated local database and creating a trusted owner, switch to the desired workspace and use Clients and Websites in the navigation. Owner/administrator roles can add and edit records, including archiving via status. Developer/viewer roles remain read-only. Inventory stores website base URLs but does not contact them. Monitoring is disabled for inventory records unless explicitly authorized in the Monitoring module.

For a fictional local demo, pass the ID of an existing verified local user:

```sh
cd application
php artisan site-manager:demo USER_ID
```

The command creates a separate workspace with five fictional clients and eight websites using reserved .test domains, rejects repeat creation for the same user, and is disabled outside local/testing. No real client data, network checks or default accounts are created.

## Phase 3: authorized website monitoring

Select Monitoring and configure a non-demo, active website as an owner or administrator only after obtaining permission to monitor the exact public URL. The dashboard shows recent observations, HTTP status, response duration, TLS certificate expiry when reported, and incident history. Observed availability excludes unknown results; it is not a guarantee of continuous uptime.

The Laravel scheduler invokes `site-manager:monitor` every minute, processing a bounded batch with a five-minute target interval per website. To run the scheduler after a verified private Hostinger deployment, configure cron using the confirmed PHP 8.4 CLI and the actual private application path:

```sh
/opt/alt/php84/usr/bin/php /PRIVATE/APPLICATION/PATH/artisan schedule:run
```

Use an every-minute schedule and keep the application outside the public document root. Do not use the placeholder path as-is. Do not run live probes on client websites without authorization. The automated tests use controlled resolver and transport fixtures; real outbound transport and production scheduler behavior are not yet verified.

Monitor targets are restricted to public HTTP(S) hostnames, standard ports and the explicitly approved host. DNS answers are validated and the connection pinned; redirects are separately checked, credentials and HTTPS downgrades rejected, and responses bounded. Changing a website URL or making it inactive stops monitoring and requires renewed authorization. Observations are retained for 90 days and closed incidents for 180 days, with bounded cleanup.

## Phases 4–7: connector, maintenance workflows, MCP, and controlled writes

### WordPress connector

The GPL-2.0-or-later plugin is under `connector/jh-site-manager-connector/`. Zip that directory for installation on an authorized WordPress test installation. Register its exact HTTPS home URL in the manager, generate a one-time pairing code in **WordPress Connections**, then enter the trusted manager HTTPS URL and code in Settings → JH Site Manager. Pairing codes expire in 10 minutes; revocable site tokens expire in 90 days. The plugin sends read-only version, plugin/theme, active status and available update inventory on manual or hourly WP-Cron sync. No inbound remote commands. Inventory is reported by the site, not independently verified. The plugin passed syntax checks and an isolated real WordPress installation/activation/inventory test using a disposable MariaDB directory and a controlled WordPress HTTP response fixture. Actual network HTTPS sync remains a separate acceptance gate.

### Operations

Tasks and renewals may be completed by workspace managers. Backup records are manually reported (no backup execution, restore, or verification). Update/security views qualify stale inventory (24 hours); no malware or vulnerability scans. Reports save aggregate observations and can download an A4 PDF using Dompdf with remote resources, scripting and PHP execution disabled. Activity includes operations and MCP actions.

### Local MCP and OAuth test

In a dedicated local database, migrate and create an owner using the existing setup command. Run only on loopback. In the local private configuration set `APP_ENV=local`, `APP_URL=http://127.0.0.1:8000` and `SITE_MANAGER_LOCAL_MCP=true`. Generate dedicated local Passport keys with `php artisan passport:keys` only if they do not already exist. Start `php artisan serve --host=127.0.0.1 --port=8000`. The public production MCP and Passport routes are deliberately disabled.

Dashboard → MCP Connections can issue an eight-hour local bearer grant or pre-register a loopback OAuth public client with an exact redirect URI. The OAuth proof uses Passport authorization code + S256 PKCE, explicit consent and `mcp:use` scope. Discovery is available locally; dynamic registration is disabled. Grants are bound to the approving user, workspace and one website, not selected by tool input. For OAuth, the validated access token's client ID and user must match the grant. Local-only bearer credentials are not production OAuth. Production resource/audience binding, discovery, registration and actual ChatGPT/Claude interoperability must be completed before exposure.

Tools: `get_website_overview`, `list_open_tasks`, and `complete_task`. Read tools use stored data only. Complete task changes only an internal record, requires write-enabled grant and live manager role plus a five-minute one-time approval bound to the exact task and grant; approval consumption, mutation and audit are transactional. No remote site mutation. The dashboard playground calls shared services with matching grants, not the network endpoint. Only enable on loopback, do not use a reverse proxy or tunnel.

Run the official SDK smoke against an isolated disposable database:
```sh
npm ci --prefix tests/sdk
python3 tests/application-sdk/smoke.py
```
