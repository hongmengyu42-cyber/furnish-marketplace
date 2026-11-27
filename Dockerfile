# ── Stage 1: Base PHP 8.4 FPM + CLI image with GD (WebP/JPEG/PNG), PDO & Redis ──
FROM php:8.4-fpm-bookworm AS base

WORKDIR /app

RUN apt-get update && apt-get install -y --no-install-recommends \
        unzip git curl sqlite3 libsqlite3-dev \
        libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
        libonig-dev libxml2-dev libpq-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_mysql pdo_pgsql pdo_sqlite mbstring zip exif pcntl bcmath gd opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ── Stage 2: Frontend Vite asset builder ─────────────────────────────────────────
FROM node:22-alpine AS assets

WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# ── Stage 3: Development / Test runtime (includes PHPUnit & dev dependencies) ──
FROM base AS dev

COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader --prefer-dist

COPY . .
COPY --from=assets /build/public/build ./public/build
RUN composer dump-autoload --optimize \
    && mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views storage/app/public storage/db bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

# ── Stage 4: Production runtime (--no-dev, OPcache, PHP-FPM) ─────────────────────
FROM base AS production

COPY docker/php/conf.d/production.ini /usr/local/etc/php/conf.d/99-production.ini

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

COPY . .
COPY --from=assets /build/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views storage/app/public storage/db bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD ["php", "artisan", "app:health"]

ENTRYPOINT ["/entrypoint.sh"]
CMD ["php-fpm"]

# ── Stage 5: Production Nginx web proxy serving static & Vite assets ───────────
FROM nginx:1.27-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY public /app/public
COPY --from=assets /build/public/build /app/public/build
RUN rm -f /app/public/storage && ln -s /app/storage/app/public /app/public/storage

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD ["wget", "-qO-", "http://127.0.0.1/up"]
