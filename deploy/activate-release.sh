#!/usr/bin/env bash
# Deliberate activation. Requires a previously prepared release + private configuration.
set -euo pipefail
umask 077
root="${1:?private root}" rev="${2:?release SHA}"
[[ "$root" = /*/jh-site-manager && "$root" != *public_html* && "$rev" =~ ^[a-f0-9]{7,40}$ ]] || exit 2
release="$root/releases/$rev"
test -f "$release/REVISION" && test -f "$root/shared/.env"
test "$(cat "$release/REVISION")" = "$rev"
php=/opt/alt/php84/usr/bin/php
# Backup must be taken independently before running, especially for migrations.
[[ "${JH_BACKUP_CONFIRMED:-}" == yes ]] || { echo 'Set JH_BACKUP_CONFIRMED=yes only after a verified database backup.'; exit 2; }
cd "$release"
if [[ ! -e .env ]]; then ln -s "$root/shared/.env" .env; fi
# Keep the Passport signing pair outside release directories across upgrades.
mkdir -p "$root/shared/oauth"
for key in oauth-private.key oauth-public.key; do
    if [[ -f "$root/shared/oauth/$key" && ! -e "storage/$key" ]]; then
        ln -s "$root/shared/oauth/$key" "storage/$key"
    fi
done
"$php" artisan config:clear
"$php" artisan migrate --force
"$php" artisan migrate:status
"$php" artisan optimize
# Atomic link swap; previous release stays available for rollback.
ln -s "$release" "$root/.current-$rev"
mv -Tf "$root/.current-$rev" "$root/current"
echo "Activated $rev. Verify HTTPS, /login, /up, public assets, protected routes and cron."
