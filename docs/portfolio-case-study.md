# JH Site Manager — website maintenance and client management MCP

A custom Laravel/React workspace for freelance developers and website maintenance teams. The demo uses fictional clients and reserved-domain websites rather than customer data.

- Manage client and website inventory within isolated workspaces.
- Track uptime, maintenance, renewals, reported backup and security observations; export PDF reports.
- Pair an opt-in WordPress connector for read-only inventory.
- Connect an authorized MCP client using workspace-wide, selected-site or single-site OAuth grants, paginated portfolio read tools and explicit, expiring confirmation for internal task completion.

## Demo captures
- [Dashboard (desktop)](screenshots/dashboard-1440.png)
- [Dashboard (mobile)](screenshots/dashboard-390.png)
- [Website inventory](screenshots/modules_websites-1440.png)
- [MCP connections](screenshots/modules_mcp-connections-1440.png)

These screenshots are from a disposable local database, not a live client environment. Automated tests cover SQLite, isolated MariaDB CI, local MCP SDK and synthetic HTTPS OAuth. Live Hostinger Laravel, real WordPress HTTPS sync, production OAuth client acceptance and cron setup are separate acceptance gates. Do not represent reported security/backup observations as vulnerability scans or restore tests.
