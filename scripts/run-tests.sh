#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

PHP_BIN=""
if command -v php >/dev/null 2>&1; then
  PHP_BIN="$(command -v php)"
elif [[ -x "/Applications/XAMPP/xamppfiles/bin/php" ]]; then
  PHP_BIN="/Applications/XAMPP/xamppfiles/bin/php"
fi

if [[ -n "$PHP_BIN" ]] && "$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);'; then
  echo "Running PHPUnit suite via native $PHP_BIN..."
  "$PHP_BIN" artisan config:clear --ansi
  "$PHP_BIN" artisan test "$@"
  exit $?
fi

if command -v docker >/dev/null 2>&1 && docker info >/dev/null 2>&1; then
  echo "Running PHPUnit suite inside PHP 8.4 Docker container..."
  docker compose run --rm test php artisan test "$@"
  exit $?
fi

echo "Native PHP 8.3+ and Docker daemon are unavailable in this shell."
echo "Start Docker Desktop and run: docker compose run --rm test"
echo "Running syntax validation on available PHP runtime (${PHP_BIN:-none})..."

if [[ -n "$PHP_BIN" ]]; then
  find app database routes tests -name "*.php" -print0 | xargs -0 -n1 "$PHP_BIN" -l >/dev/null
  echo "Syntax check passed across app/, database/, routes/, and tests/."
fi

exit 1
