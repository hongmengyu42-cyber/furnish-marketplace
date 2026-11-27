#!/bin/sh
set -e

ROLE="${CONTAINER_ROLE:-app}"

if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views storage/app/public bootstrap/cache

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -n "${DB_DATABASE:-}" ] && [ "${DB_DATABASE}" != ":memory:" ]; then
    mkdir -p "$(dirname "$DB_DATABASE")"
    touch "$DB_DATABASE"
fi

if [ ! -L public/storage ] && [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

if [ "${DB_CONNECTION:-sqlite}" != "sqlite" ] && { [ -n "${DB_HOST:-}" ] || [ -n "${DB_URL:-}" ]; }; then
    echo "==> Waiting for database..."
    ATTEMPTS=0
    until php -r '
        $driver = getenv("DB_CONNECTION") ?: "mysql";
        $url = getenv("DB_URL") ?: "";
        $parts = $url !== "" ? parse_url($url) : [];
        $host = getenv("DB_HOST") ?: ($parts["host"] ?? "");
        $defaultPort = ($driver === "pgsql" || str_starts_with($url, "postgres")) ? 5432 : 3306;
        $port = getenv("DB_PORT") ?: ($parts["port"] ?? $defaultPort);
        if ($host === "") { exit(0); }
        $conn = @fsockopen($host, (int) $port, $errno, $errstr, 2);
        if (!$conn) { exit(1); }
        fclose($conn);
    '; do
        ATTEMPTS=$((ATTEMPTS + 1))
        if [ "$ATTEMPTS" -ge 30 ]; then
            echo "Timed out waiting for database connection." >&2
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
    elif [ "${APP_SEED:-false}" = "if_empty" ]; then
        if php -r '
            require "vendor/autoload.php";
            $app = require "bootstrap/app.php";
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            try {
                $empty = Illuminate\Support\Facades\DB::table("users")->count() === 0
                    && Illuminate\Support\Facades\DB::table("products")->count() === 0;
                exit($empty ? 0 : 1);
            } catch (\Throwable $e) {
                fwrite(STDERR, $e->getMessage() . PHP_EOL);
                exit(1);
            }
        '; then
            echo "==> Empty database detected, seeding initial catalog and accounts..."
            php artisan db:seed --force
        fi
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
