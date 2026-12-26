# Technical architecture and Phase 0 decisions

## Proposed deployment
One monorepo; Laravel 13 (PHP 8.3+; prefer PHP 8.4 if hosting verifies support), React/TypeScript/Inertia, Tailwind, Lucide, accessible components, Vite-built static assets, native MySQL/MariaDB, PHP CLI cron. No separate cloud database, persistent Node, Redis or queue worker required. Final dependency versions remain gated on PHP/Composer verification and dependency resolution. The local transport experiment is intentionally standalone and does not select a final framework or SDK.

```mermaid
flowchart TD
    B[Browser and Inertia UI] --> A[Laravel application]
    C[ChatGPT / Claude] --> O[OAuth discovery and consent]
    O --> M[MCP HTTP endpoint]
    M --> P[Workspace and tool authorization]
    B --> P
    P --> S[Shared domain services]
    W[WP connector outbound HTTPS] --> I[Pairing and ingestion]
    I --> S
    H[Hostinger Cron] --> J[Bounded database jobs]
    J --> S
    J --> G[Public URL validation and monitor]
    G --> S
    S --> D[(Native MySQL / MariaDB)]
```

## MCP package evaluation
- Laravel MCP: framework-native routing, tool definitions, Inspector/test helpers and documented Passport integration; preferred initial candidate. Verify actual release constraints, protocol support and JSON response path. Its documented scope limitations require independent connection-specific authorization.
- Official MCP PHP SDK (mcp/server or mcp/sdk): framework-agnostic, supports HTTP, both handshake and newer stateless protocol eras; upstream describes pre-1.0 maturity as experimental. Candidate if Laravel MCP lacks required transport or client compatibility. Pin an exact compatible release after a real Composer install and conformance run.
- Handwritten endpoint in poc/: minimal transport exploration only; intentionally not a full implementation or substitute for a maintained SDK.

Sources:
- https://laravel.com/php/docs/mcp
- https://laravel.com/blog/laravel-mcp-server-auth-security-best-practices
- https://github.com/modelcontextprotocol/php-sdk
- https://modelcontextprotocol.io/specification/2025-11-25/basic/transports
- https://modelcontextprotocol.io/specification/2026-07-28/changelog

The experiment implements legacy handshake-era JSON responses for selected revisions (2025-03-26, 2025-06-18, 2025-11-25). The newer 2026-07-28 protocol removes the handshake, so the production integration must explicitly test both eras or document the specific working client versions. No universal compatibility claim.

## Auth and data isolation
Use Laravel session security for dashboard users, roles Owner/Admin/Developer/Viewer; require membership for every workspace-scoped query and action. Nested entities use workspace-qualified lookups and relational constraints. The application, API, MCP and cron share services, validation, authorization and audit logging. Tokens must never select a workspace from untrusted tool input.

Use Laravel Passport as the initial OAuth AS candidate; verify authorization code + PKCE S256, canonical resource audience binding, exact redirect URIs, metadata discovery and challenge, revocation, expiry, refresh handling, and compatible client registration (CIMD preferred when supported, pre-registration or DCR fallback as necessary). Test actual package capabilities: do not assume Passport alone implements MCP resource indicators or all discovery endpoints. Separate grants per AI connection, bound to workspace and user; intersect role, connection, tool, client and website permissions on each call. Never pass through external tokens. Read-only by default; mutations require a separate one-time server-side approval bound to principal, canonical arguments, operation and expiry; atomic consumption and mutation with audit trail. Treat tool content as untrusted data, not privileged instructions. Production auth is a hard acceptance gate.
Source: https://modelcontextprotocol.io/specification/2026-07-28/basic/authorization

## Data and services
- Workspaces, memberships, clients, websites; unique workspace-scoped identifiers. Use UTC and display workspace/user zone.
- Monitoring jobs/checks/incidents/TLS/response observations; indexed time series (website_id, checked_at), finite retention, aggregation. Unknown is distinct from successful.
- WordPress connector pairs with single-use expiring code, stores revocable site token securely, pushes approved inventory snapshots outbound over HTTPS. No privileged remote WordPress actions in 0.1.0.
- Updates and security observations derived from actual checks; separate reported backup records, tasks and history, renewals, reports and audit logs.
- Monitoring only approved public HTTP(S) destinations; restrict ports, validate all DNS A/AAAA before connecting, pin vetted IP with TLS hostname verification, revalidate every redirect, block private/link-local/reserved/metadata ranges incl IPv6 and IPv4-mapped addresses, disable credential forwarding, cap body, time and redirects. Reject ambiguous URL forms. No intrusive scans.
- Cron leases use database transaction and expiry, bounded batches, retries, stale lock recovery, retention. Avoid overlap and enforce per-run time budget. No permanent service dependencies.
- Reports snapshot verified data and qualify missing fields; PDF generated server-side after choosing compatible library. Demo fictional sites use reserved domains, monitoring disabled.

## Phase gates
0: repository/environment discovery, hosting documentation, isolated transport POC + test, actual target hosting runtime and SDK compatibility probe before foundation.
1: framework/locked dependencies, secure initial admin, session auth, tenancy policies, CI, responsive shell. Verify cross-workspace tests first.
2: clients/websites, real metrics and demo dataset; CRUD, filtering and tenancy tests.
3: monitoring and scheduled jobs, SSRF/TLS/incident tests and authorized targets only.
4: GPL-compatible WP connector pairing/sync; authorized local/test WordPress installation, revocation and replay tests.
5: tasks, renewals, security, backups and reporting; data freshness and audit tests.
6: maintained MCP package, OAuth discovery/consent, read tools, permissions and audit; protocol and auth conformance tests.
7: controlled writes, approval and playground; replay/atomicity/idempotency tests.
8: Inspector and actual ChatGPT/Claude, supported workflow instructions and evidence; ask for account assistance if required.
9: full automated security/UI/accessibility and performance QA at 1440/1280/768/390; fix regressions.
10: target deployment build, database/cron/proxy/HTTPS probes, backup and rollback, explicit deployment approval.
11: docs, real screenshots, case study and demos, connector ZIP, 0.1.0 release candidate. No release tag without approval.

## Local dependency verification
On 2026-12-26, an isolated Composer installation under PHP 8.4.29 successfully resolved Laravel 13.49.0, Laravel MCP 1.4.0 and Laravel Passport 13.14.0. Composer platform checks and advisory audit passed at that time. This validates local dependency compatibility, not OAuth or hosted protocol behavior. The production app will use its own committed lockfile. The existing local POC also passed its 20 wire checks and official TypeScript client under PHP 8.4.

## Maintained SDK transport proof
The isolated Laravel 13.49.0 fixture using Laravel MCP 1.4.0 and Passport 13.14.0 successfully completed real initialize, tools/list, and tools/call using official TypeScript SDK 1.32.3; unauthenticated HTTP request was rejected by local bearer middleware. This is repeatable with tests/laravel-sdk/run.sh, executed successfully after fresh install. It is not production authentication and does not establish OAuth conformance, resource audience binding, or actual ChatGPT/Claude compatibility.

### Phase 3 implementation

Monitoring is opt-in for active, non-demo websites and bound to an explicitly approved URL. Only workspace owners and administrators can change the configuration. A scheduler processes at most five due checks per invocation with a soft time budget and expiring leases; changing configuration invalidates stale results. DNS resolution can exceed the nominal transport time budget. Same-host redirects are permitted only after URL and DNS validation, with HTTPS downgrade blocked. Public-address-pinned cURL checks record metadata only; authentication/rate-limiting responses and blocked targets are unknown, not confirmed failures. A confirmed failure opens an incident, subsequent failures retain the same open incident, and unknown observations do not resolve it; recovery or monitoring cessation closes it with distinct reasons. The dashboard's availability is based on observed up/down results, not continuous uptime. Retain observations for 90 days and closed incidents for 180 days, subject to bounded cleanup. No external live checks are used by automated tests.

### Phases 4–7 implementation constraints

The WordPress connector pushes bounded metadata over HTTPS without enabling incoming control. Pairing and bearer values are hashed in the manager database; the local plugin stores its bearer in a non-autoloaded option. Snapshots are sequence-checked and configuration changes revoke previous authorization. Backup records are reported, security observations limited to actual inventory, and reports preserve qualifications in immutable aggregate snapshots. PDF output has no remote asset fetching.

AI access is deliberately local-only with a feature flag and loopback request validation. The local OAuth client uses Passport authorization code + PKCE with exact loopback callback registration and a consent page showing the grant. The validated client/user binding is checked on each MCP call, together with live workspace membership and site eligibility. The production canonical resource audience, registration, refresh/revocation conformance and AI client behavior still require acceptance. A local development bearer is a separate alternative for the SDK smoke test, never a production credential. The only write is complete_task for an internal maintenance record; consent is bound to grant, exact task ID, principal, operation and expiry, with transactional consumption and auditing. Playground reuses the same checks.
