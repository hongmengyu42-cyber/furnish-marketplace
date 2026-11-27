#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

PHP_BIN="${PHP_BIN:-php}"
NPM_BIN="${NPM_BIN:-npm}"
MAINTENANCE_MODE="${MAINTENANCE_MODE:-false}"
WITH_SEED="${WITH_SEED:-false}"

cleanup() {
  if [[ "$MAINTENANCE_MODE" == "true" ]]; then
    "$PHP_BIN" artisan up >/dev/null 2>&1 || true
  fi
}
trap cleanup EXIT

echo "==> Installing Composer production dependencies..."
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

if [[ -f package-lock.json ]]; then
  echo "==> Building production Vite frontend bundle..."
  "$NPM_BIN" ci --ignore-scripts
  "$NPM_BIN" run build
fi

if [[ "$MAINTENANCE_MODE" == "true" ]]; then
  echo "==> Entering maintenance mode..."
  "$PHP_BIN" artisan down --retry=60 --refresh=15 || true
fi

echo "==> Ensuring storage symlink and running database migrations..."
if [[ ! -L public/storage && ! -e public/storage ]]; then
  "$PHP_BIN" artisan storage:link --no-interaction
fi
"$PHP_BIN" artisan migrate --force

if [[ "$WITH_SEED" == "true" ]]; then
  echo "==> Running idempotent seeders..."
  "$PHP_BIN" artisan db:seed --force
fi

echo "==> Refreshing framework caches..."
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize

echo "==> Signaling queue workers to gracefully restart..."
"$PHP_BIN" artisan queue:restart

echo "==> Verifying application health..."
"$PHP_BIN" artisan app:health

if [[ "$MAINTENANCE_MODE" == "true" ]]; then
  echo "==> Exiting maintenance mode..."
  "$PHP_BIN" artisan up
  MAINTENANCE_MODE="false"
fi

echo "==> Deployment complete."
