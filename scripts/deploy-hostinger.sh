#!/usr/bin/env bash
# Update aplikasi di Hostinger (erp-udang.djitu.id) dari commit HEAD lokal.
# Pakai dari Git Bash di folder project:  bash scripts/deploy-hostinger.sh
# Tidak menyentuh .env server, database (hanya migrate), atau situs lain.
set -euo pipefail

HOST=147.93.80.47
PORT=65002
USER_SSH=u904271640
KEYDIR="${USERPROFILE:-$HOME}/.erp-udang-deploy"
REMOTE=domains/erp-udang.djitu.id
SSH_OPTS=(-i "$KEYDIR/id_ed25519" -o UserKnownHostsFile="$KEYDIR/known_hosts" -o StrictHostKeyChecking=yes -o BatchMode=yes)

TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

echo "› Menyiapkan paket dari HEAD ($(git rev-parse --short HEAD))"
git archive --format=tar HEAD | tar -x -C "$TMP"
(cd "$TMP" && composer install --no-dev --optimize-autoloader --no-interaction --no-scripts -q && rm -rf tests phpunit.xml)
tar -czf "$TMP.tgz" -C "$TMP" .

echo "› Upload"
scp "${SSH_OPTS[@]}" -P "$PORT" "$TMP.tgz" "$USER_SSH@$HOST:$REMOTE/release.tgz"
rm -f "$TMP.tgz"

echo "› Pasang di server"
ssh "${SSH_OPTS[@]}" -p "$PORT" "$USER_SSH@$HOST" "set -e
cd $REMOTE/laravel
php artisan down --retry=30 || true
tar -xzf ../release.tgz -C . && rm ../release.tgz
php artisan migrate --force --no-interaction
php artisan filament:assets
php artisan optimize
php artisan filament:optimize
php artisan up"

echo "✓ Selesai: https://erp-udang.djitu.id"
