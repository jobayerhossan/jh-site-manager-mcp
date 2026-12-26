#!/usr/bin/env bash
# Package committed application source and a matching production asset build.
set -euo pipefail
cd "$(dirname "$0")/.."
out="${1:?absolute output directory}"
[[ "$out" = /* ]] || exit 2
test -z "$(git status --porcelain --untracked-files=normal)" || { echo 'Commit all changes before packaging.'; exit 2; }
sha="$(git rev-parse HEAD)"
mkdir -p "$out"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
git archive HEAD application | tar -xf - -C "$tmp"
test -f application/public/build/manifest.json
cp -R application/public/build "$tmp/application/public/build"
tar -czf "$out/jh-site-manager-$sha.tar.gz" -C "$tmp/application" .
git archive --format=zip HEAD:connector -o "$out/jh-site-manager-connector-$sha.zip"
(cd "$out"; shasum -a 256 "jh-site-manager-$sha.tar.gz" "jh-site-manager-connector-$sha.zip" > "SHA256SUMS-$sha.txt")
echo "Packaged $sha"
