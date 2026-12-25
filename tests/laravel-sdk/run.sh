#!/bin/sh
set -eu
base=$(CDPATH='' cd -- "$(dirname -- "$0")" && pwd)
work=$(mktemp -d "${TMPDIR:-/tmp}/jh-laravel-sdk.XXXXXXXX")
trap 'rm -rf -- "$work"' EXIT
composer create-project laravel/laravel "$work/app" '^13.0' --no-interaction --no-scripts --no-plugins --no-progress
cd "$work/app"
composer require 'laravel/framework:13.49.0' 'laravel/mcp:1.4.0' 'laravel/passport:13.14.0' --no-interaction --no-scripts --no-plugins --no-progress
cp .env.example .env
php artisan key:generate --no-interaction
php artisan package:discover --no-interaction >/dev/null
cp -R "$base/fixtures/." "$work/app/"
python3 "$base/smoke.py" "$work/app"
