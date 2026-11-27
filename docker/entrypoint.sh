#!/bin/sh
set -e

ROLE="${CONTAINER_ROLE:-app}"

mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views storage/app/public bootstrap/cache

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -n "${DB_DATABASE:-}" ] && [ "${DB_DATABASE}" != ":memory:" ]; then
    mkdir -p "$(dirname "$DB_DATABASE")"
    touch "$DB_DATABASE"
fi

if [ ! -L public/storage ] && [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

if [ "${DB_CONNECTION:-sqlite}" != "sqlite" ] && [ -n "${DB_HOST:-}" ]; then
    echo "==> Waiting for database (${DB_HOST}:${DB_PORT:-3306})..."
    ATTEMPTS=0
    until php -r '
        $driver = getenv("DB_CONNECTION") ?: "mysql";
        $host = getenv("DB_HOST");
        $port = getenv("DB_PORT") ?: ($driver === "pgsql" ? 5432 : 3306);
        $conn = @fsockopen($host, (int) $port, $errno, $errstr, 2);
        if (!$conn) { exit(1); }
        fclose($conn);
    '; do
        ATTEMPTS=$((ATTEMPTS + 1))
        if [ "$ATTEMPTS" -ge 30 ]; then
            echo "Timed out waiting for database host ${DB_HOST}." >&2
            exit 1
        fi
        sleep 2
    done
fi

SHOULD_MIGRATE="false"
if [ "${RUN_MIGRATIONS:-}" = "true" ]; then
    SHOULD_MIGRATE="true"
elif [ "$ROLE" = "app" ] && [ "${SKIP_MIGRATIONS:-false}" != "true" ]; then
    SHOULD_MIGRATE="true"
fi

if [ "$SHOULD_MIGRATE" = "true" ]; then
    echo "==> Running migrations..."
    php artisan migrate --force

    if [ "${APP_SEED:-false}" = "true" ]; then
        echo "==> Seeding database..."
        php artisan db:seed --force
    fi
fi

if [ "${APP_CACHE:-false}" = "true" ]; then
    echo "==> Optimizing Laravel configuration, routes, events, and views..."
    php artisan optimize
fi

if [ "$#" -gt 0 ]; then
    echo "==> Starting container role '${ROLE}': $*"
    exec "$@"
fi

case "$ROLE" in
    worker)
        echo "==> Starting Laravel queue worker..."
        exec php artisan queue:work "${QUEUE_CONNECTION:-redis}" --sleep=3 --tries=3 --timeout=90 --max-time=3600
        ;;
    scheduler)
        echo "==> Starting Laravel scheduler..."
        exec php artisan schedule:work
        ;;
    *)
        echo "==> Starting PHP-FPM application..."
        exec php-fpm
        ;;
esac
