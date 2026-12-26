# Project status

Current phase: Phases 4–7 — connector, operations, local MCP/OAuth and internal approval workflow implemented; real-network WordPress sync, production OAuth and hosted deployment gates remain pending.

- GitHub repository inspected: public, empty, main default, push permission shown.
- Cloud executor: Node 24, Git available; PHP/Composer unavailable and package install lacks privileges.
- Developer Mac: installed Homebrew PHP 8.4.29 (keg-only, explicit path) and verified Composer 2.11.4. XAMPP PHP 8.2.4 unchanged. All 15 required extensions loaded, including PDO MySQL. PHP 8.4 local wire and official SDK tests passed.
- Proposed Laravel 13 + PHP 8.3+ (prefer 8.4), React/Inertia, native MySQL/MariaDB, cron, Laravel MCP + Passport candidates; isolated Composer compatibility probe installed Laravel 13.49.0, Laravel MCP 1.4.0 and Passport 13.14.0, platform requirements and advisory audit passed. Maintained Laravel MCP package fixture also passed official SDK initialize/discover/execute and unauthorized middleware rejection in a fresh isolated app. Production lockfile and OAuth/resource binding remain pending.
- Local proof of concept: read-only get_server_info, bearer gate, Origin/Host checks, bounded body, JSON HTTP only, no network calls or data mutation.
- Verified locally: PHP syntax check, 20 HTTP wire tests, official TypeScript MCP SDK 1.32.3 client initialize/discover/execute (all passed). Tests use a random loopback port and token. GitHub Actions run 51855058891 passed all smoke jobs (PHP 8.2, 8.3, 8.4), including official SDK interoperability.
- Hostinger: user confirms PHP 8.4 selected on temporary site. HTTPS certificate verified; root returns 403, README 200, POC router, .env and .git/HEAD 403. These limited observations do not establish all source paths are protected. Actual public entry point and private source separation pending.
- Target plan confirmed by owner: Hostinger Unlimited shared hosting. SSH worked with a dedicated key; PHP web and explicit CLI 8.4.29, Composer 2.9.8, outbound HTTPS, JSON-RPC POST with Authorization forwarded, anonymous rejection, and GET 405 confirmed. Temporary hosted probe removed and confirmed 404. Native PDO MySQL present; database server version and actual cron run still pending. Sodium disabled by default on web and CLI; installed module loads explicitly on CLI and complete Composer non-dev platform check then passes. No persistent hosting changes made.
- Pending: enable sodium in hPanel, confirm web runtime, database and cron verification, production OAuth/resource binding; no production deploy, DNS change, AI client claims, paid services or release tag.
- Next: enable Sodium and verify web runtime; obtain dedicated database and cron verification before deployment; then Phase 1 foundation with maintained SDK and authorization acceptance gates.

## 2026-12-26 — verification follow-up

Phase 1 application foundation is present on the feature branch in `application/` (Laravel 13, PHP 8.4, React/Inertia, locked Composer and npm dependencies, closed public registration, trusted owner setup, workspace membership and access policies). Earlier Phase 0 pending items above are superseded as follows: owner-provided hPanel evidence confirms the dedicated MariaDB 12.3.4 database and a PHP 8.4.29 cron run with Sodium enabled. Hosted Laravel/PDO connection and migrations require private database configuration and remain pending. Do not assume production OAuth support or deploy publicly until the dedicated gates pass.

Local complete CI command passed on PHP 8.4.29/Node 24: Composer lock synchronized without package version changes, frontend production build, formatting, PHPStan level 7, TypeScript, and 46 automated tests (185 assertions). Root phase1 CI targets an isolated MariaDB 11.4 service in addition to SQLite. Hosted MariaDB 12.3.4 application connection remains pending. Visual browser validation and production deployment are not claimed.

## Phase 2 — inventory (2026-12-26)

- Workspace-scoped client and website records, composite foreign-key isolation, unique normalized website base URLs per workspace, optional client assignments and status-based archiving (no permanent deletion).
- Owner/administrator management; developer/viewer read-only, stale workspace form protection, server-side validation, paginated filters, and actual workspace dashboard metrics.
- Explicit local/testing demo command creates a separate workspace with five fictional clients and eight reserved-domain websites, tagged as demo. No default account seeding, live checks, or remote website actions.
- Local checks passed: 58 tests / 349 assertions, PHPStan level 7, TypeScript, formatting and production build. GitHub push CI passed including MariaDB. Browser visual verification, hosted Laravel connection, production OAuth and monitoring remain pending.

## Phase 3 — monitoring (2026-12-26)

- Authorized opt-in on active non-demo websites; owner/administrator changes, workspace-scoped history, five-minute target interval, bounded batches and lease recovery.
- Public DNS validation, pinned verified destination IP, same-host redirect revalidation, no downgrade or proxy, bounded responses; no response body persisted. Unknown results are distinct from confirmed up/down.
- Uptime observations, HTTP status, response latency, observed TLS expiry, incident detection, deduplication and recovery, configuration-change stop semantics, and finite retention.
- Local complete CI passed: 71 tests / 509 assertions, PHPStan level 7, formatting, TypeScript and production build (SQLite). GitHub push CI passed including isolated MariaDB integration.
- No live client probes, cURL real-network verification, visual browser QA, production cron changes, hosted app migration, or production OAuth verification are claimed.

## Phases 4–7 — combined branch (2026-12-26)

- Phase 4: GPL connector source, exact-site opt-in, hashed expiring one-use pairing codes and site tokens, snapshot ingestion with replay rejection and revocation; local API tests, plugin syntax check, and a real isolated WordPress installation/activation/inventory test using a disposable MariaDB instance and mocked outbound HTTP response. Real-network HTTPS sync remains unverified.
- Phase 5: scoped tasks, renewal records, reported backups, inventory-based updates and security observations, saved aggregate reports with actual Dompdf PDF output, operations audit. Data is explicitly reported or sampled, not a vulnerability or restore test.
- Phase 6: maintained Laravel MCP server with read tools, explicit website/user/workspace grants, local Passport consent, pre-registered public OAuth client, discovery and PKCE exchange tested with ephemeral RSA keys; no dynamic registration. Local-only HTTP SDK roundtrip succeeded using an isolated temporary SQLite database. Production resource binding and actual ChatGPT/Claude compatibility remain unverified, so production MCP/Passport routes are disabled.
- Phase 7: write-enabled grant is explicit; exact task completion approval expires in five minutes and is consumed atomically with the internal mutation and audit. Replays denied; dashboard playground uses the same domain services. No remote WordPress mutation or automatic AI actions.
- Local suite: 79 tests / 577 assertions; production build, formatting, PHPStan level 7 and TypeScript passed. Dompdf 3.1.6 locked; Composer install reports no advisory findings. GitHub CI pending at this record. No production changes or visual browser verification.

## Phases 8–11 — release candidate (2026-12-26)

- Phase 8: opt-in canonical HTTPS OAuth endpoints, exact registered client callbacks, PKCE S256 and exact resource binding to issued token, active grant and workspace/site policy. Wrong resource, authorization code replay and unbound token are rejected in synthetic HTTPS feature tests. Remote MCP defaults off; Passport JWT audience remains its client identifier, with resource binding enforced server-side on every MCP call.
- Phase 9: full local CI 80 tests / 593 assertions, production build and static analysis passed. Real browser local disposable fixture: 52 checks over 13 routes at four widths, no horizontal page overflow or JS exceptions. Sample actual UI captures included.
- Phase 10: private release packaging, explicit preparation/activation, public-root deny rules and gateway, database backup and rollback instructions. Hostinger SSH/PHP/Sodium verified; production app DB credentials, migrations, gateway routing, cron, and real-client acceptance still pending. Git checkout alone does not install or activate Laravel.
- Phase 11: portfolio case study and demo captures, reproducible connector ZIP and private application archive. No live deployment, release tag or real ChatGPT/Claude network acceptance claimed.

## Workspace MCP authorization correction — 2026-12-26

One connection is scoped to a single workspace and authenticated user. Explicit `all` includes future active websites; `selected` permits only saved IDs in that workspace; `single` remains backward-compatible and existing grants are not broadened. Paused/archived, foreign-workspace and unselected sites are excluded. New read tools: list_websites, list_clients, get_workspace_summary, list_maintenance_records; existing overview and tasks accept a scoped website ID. Read-only by default; exact once-only approval required for task completion. No remote WordPress mutation. Portal consent discloses the scope, and read results are paginated. Local suite: 83 tests / 622 assertions; static and official SDK checks pass. Hosted acceptance remains pending until the new private release is activated.
