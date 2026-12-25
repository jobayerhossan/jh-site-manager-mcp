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
