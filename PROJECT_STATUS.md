# Project status

Current phase: Phase 0 — local feasibility, not yet fully accepted.

- GitHub repository inspected: public, empty, main default, push permission shown.
- Cloud executor: Node 24, Git available; PHP/Composer unavailable and package install lacks privileges.
- Developer Mac: XAMPP PHP 8.2.4 CLI and curl, OpenSSL, PDO MySQL, mbstring, XML available. PHP version is unsuitable for Laravel 13 and must not be used for production.
- Proposed Laravel 13 + PHP 8.3+ (prefer 8.4), React/Inertia, native MySQL/MariaDB, cron, Laravel MCP + Passport candidates; actual compatible lockfile and OAuth/resource binding not verified.
- Local proof of concept: read-only get_server_info, bearer gate, Origin/Host checks, bounded body, JSON HTTP only, no network calls or data mutation.
- Verified locally: PHP syntax check, 20 HTTP wire tests, official TypeScript MCP SDK 1.32.3 client initialize/discover/execute (all passed). Tests use a random loopback port and token. GitHub Actions run 51855058891 passed all smoke jobs (PHP 8.2, 8.3, 8.4), including official SDK interoperability.
- Pending: target hosting confirmation; no production deploy, DNS change, AI client claims, paid services or release tag.
- Next: verify plan, isolated hosting probe and modern PHP/Composer runtime, package compatibility and SDK/authorization test; then foundation.
