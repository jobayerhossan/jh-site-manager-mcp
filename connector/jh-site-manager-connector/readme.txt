=== JH Site Manager Connector ===
License: GPL-2.0-or-later
Stable tag: 0.1.0
Read-only outbound WordPress inventory. Install only on an authorized test website. Pair with the exact registered HTTPS home URL. Sync manually or via WP-Cron hourly. Server-side tokens expire in 90 days. Disconnect locally and revoke in manager. Token saved in non-autoloaded WordPress option; protect database backups. No remote update execution or vulnerability assessment. Inventory counts are capped at 200 plugins and 100 themes; update data depends on WordPress transients. Tested on an isolated WordPress installation with a controlled HTTP response; not yet tested with real-network HTTPS sync on a live installation.
