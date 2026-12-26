#!/usr/bin/env bash
# Run in an authorized private domain directory. No activation/migrations.
set -euo pipefail
umask 077
root="${1:?private release root}" archive="${2:?trusted application tar.gz}" revision="${3:?commit SHA}"
[[ "$revision" =~ ^[a-f0-9]{7,40}$ ]] || exit 2
[[ "$root" = /*/jh-site-manager && "$root" != *public_html* ]] || exit 2
php=/opt/alt/php84/usr/bin/php
mkdir -p "$root/releases" "$root/shared"
release="$root/releases/$revision"
[[ ! -e "$release" ]] || { echo 'Revision already exists; review it first.'; exit 2; }
mkdir "$release"
tar -xzf "$archive" -C "$release"
test -f "$release/artisan" && test -f "$release/public/build/manifest.json"
test ! -e "$release/.env"
(cd "$release" && "$php" /usr/local/bin/composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts && "$php" /usr/local/bin/composer check-platform-reqs --no-dev)
mkdir -p "$release/storage/framework/"{cache,sessions,views} "$release/storage/logs" "$release/bootstrap/cache"
printf '%s\n' "$revision" > "$release/REVISION"
echo "Prepared private release $revision; not active. Configure shared .env, backup DB, migrate and verify before activating."
