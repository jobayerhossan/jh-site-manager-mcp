# Hostinger feasibility — 2026-12-26

Published documentation establishes general platform capability, not the exact account configuration.

| Check | Evidence / status |
| --- | --- |
| Laravel | Web and Cloud hosting supported; Laravel 13 requires PHP >=8.3. |
| PHP runtime | Verify selected PHP 8.4 or >=8.3, CLI and web versions separately, extensions ctype/curl/dom/fileinfo/filter/hash/mbstring/openssl/pcre/PDO/pdo_mysql/session/tokenizer/XML, and required package extensions. |
| Composer / SSH | Documented Composer 2 on Premium, Business, Cloud; exact plan and SSH access unverified. |
| MySQL / MariaDB | Native MySQL supported; exact server version, storage, connection and statement limits unverified. |
| Document root | Laravel public directory only; confirm hPanel routing or securely separate private app files from public_html. |
| Cron | hPanel scheduled jobs supported; exact minimum interval, execution timeout, overlap and CLI path unverified. |
| Persistent processes | Not required; use bounded, database-backed cron batches. |
| Outbound HTTPS / TLS | Account-specific cURL and OpenSSL inspection, DNS, pinned IP and CA trust must be tested. |
| Auth forwarding | Confirm Authorization header passes to PHP and redirects/metadata routes work. |
| MCP transport | JSON POST is feasible in principle; must test actual HTTPS endpoint, request/response buffering, timeouts and GET 405 behavior. |
| Limits | Actual plan/version determines PHP execution, workers, memory, IO, database quotas. Do not assume published maxima apply. |

Sources:
- https://www.hostinger.com/support/6152127-how-to-deploy-laravel-at-hostinger/
- https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/
- https://www.hostinger.com/support/5792082-how-to-solve-common-composer-issues-at-hostinger/
- https://www.hostinger.com/support/which-server-capabilities-are-supported-at-hostinger/
- https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/
- https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger/
- https://laravel.com/docs/13.x/deployment

## Account-specific verification checklist
Confirm plan and plan generation, intended domain, whether SSH is enabled, and permission for isolated staging probe. Do not ask for passwords in public chat or commit credentials. Read hPanel PHP versions/options/resource usage. Over authorized SSH, run approved PHP binary -v / -m, composer2 --version, and an authenticated database SELECT VERSION() without displaying credentials. Use a private isolated test directory and a harmless controlled HTTPS test endpoint to exercise header forwarding, TLS validation, JSON MCP request/response, timing and scheduled jobs. Check that app source and env are unreachable from HTTP. Remove temporary probe resources after testing. Never deploy the local bearer POC publicly.

## Decision
Hostinger PHP hosting is a viable candidate, not yet proven for this account. Keep production untouched; no alternate hosting/database adopted. If verified constraints block modern Laravel or MCP, document blocker and request architecture approval.

## Temporary hosting check
The owner confirmed PHP 8.4 selected in hPanel on a temporary Hostinger site. An HTTPS request verified TLS and returned HTTP 403 at the root. README.md returned 200; poc/router.php, .env and .git/HEAD returned 403. This is a limited read-only check, not a complete security review or confirmation of web versus CLI versions. The application has not been deployed. Keep the real Laravel source, env and vendor outside public_html. Actual target plan, database version, cron constraints, web/CLI extensions and authorization forwarding remain pending.

## SSH and authenticated HTTP feasibility
The owner confirmed Unlimited shared hosting and enabled an independently revocable SSH key. Host key fingerprints were checked before login. Actual CLI default PHP 8.3.38; explicit PHP 8.4.29 at /opt/alt/php84/usr/bin/php; Composer 2.9.8 available through PHP 8.4. Native PDO MySQL extension and MariaDB client available; database server version still unverified (no database credentials used). Account CLI lacks crontab; hPanel scheduler must be used and actual run verified. Outbound verified HTTPS succeeded. Target domain private directory is writable.
A random short-lived token-protected HTTP probe returned 404 without authorization, valid JSON-RPC ping response 200 with Authorization forwarded to PHP, and 405 for authenticated GET; PHP web 8.4.29, memory limit 512M, execution limit 300s and output buffering 4096. Probe was deleted and subsequent URL returned 404. No real OAuth flow or SSE test; JSON mode is confirmed.
The actual resolved Laravel/MCP/Passport lockfile was checked on hosted PHP 8.4 with Composer check-platform-reqs --lock --no-dev in a private temporary directory. The only failure was ext-sodium (lcobucci/jwt). The existing sodium.so loads via explicit PHP CLI -d extension=sodium.so; all requirements pass with it. Browser PHP also lacks sodium, so enable via the site's PHP extensions in hPanel and recheck before deploying. No platform requirements bypassed. Private probe files were removed. Exact plan version/quotas and actual database/cron configuration remain unverified. Do not expose secrets or change production configuration without approval.

## Owner-provided database and cron evidence (2026-12-26)

- The dedicated native database is assigned, with external connections disabled. phpMyAdmin returned `12.3.4-MariaDB-log` from `SELECT VERSION(), DATABASE()` on the dedicated database.
- hPanel showed execution of the temporary `* * * * *` PHP cron test at 05:30:41 Asia/Dhaka with output `JH MCP Cron OK | PHP 8.4.29 | Sodium: Enabled`. Owner was asked to remove only the temporary job after verification; removal not independently confirmed.
- This demonstrates the native database service and cron PHP runtime. Laravel/PDO access with dedicated credentials, migrations on authorized hosting, private/public document-root isolation, and production OAuth remain unverified. No credentials or screenshots of secrets are included.
