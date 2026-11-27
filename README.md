# Furnish — Multi-Vendor Furniture Marketplace

Modern Laravel 13 multi-vendor furniture & decor marketplace featuring a buyer storefront, customer order & returns portal, vendor **Shop Studio**, and global **Admin Governance Console**.

## Portals & Roles

| Portal | Route Prefix | Role Access | Capabilities |
| :--- | :--- | :--- | :--- |
| **Storefront** | `/`, `/products`, `/shops`, `/cart`, `/checkout` | Public / Customer | Multi-studio catalog & variants, per-shop delivery/pickup, coupons, Stripe & COD checkout, guest order tracking |
| **Customer Account** | `/account`, `/orders`, `/wishlist` | Authenticated Customer | Saved shipping address, order tracking & cancellation, invoice downloads, return requests, product reviews |
| **Shop Studio** | `/shop/*` | `shop_owner`, `admin` | Showroom profile & zone shipping fees, product & variant catalog, sub-order fulfillment, returns, partner payout ledger |
| **Admin Console** | `/admin/*` | `admin` | Marketplace analytics, studio onboarding/verification, global commission & batch payouts, subscribers & CSV export, site CMS |

---

## Local Development

### Quick Start (Native PHP 8.3+)

```bash
composer run setup
composer run dev
```

Or step-by-step:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan storage:link
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

### Seeded Development Accounts

Created by [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php) (`password` for all accounts):

- **Admin:** `admin@example.com`
- **Shop Owner:** `owner@example.com`
- **Customer:** `test@example.com`

---

## Code Quality, Testing & CI

Convenient Make targets are defined in [Makefile](Makefile):

```bash
make test       # Runs PHPUnit via native PHP 8.3+ or Docker test container (./scripts/run-tests.sh)
make lint       # Runs php -l across app/, config/, database/, routes/, tests/
make pint       # Verifies Laravel Pint code formatting without modifying files
make cache      # Warms config, route, event, and Blade view caches (php artisan optimize)
make health     # Runs CLI dependency & codec diagnostics (php artisan app:health)
```

GitHub Actions ([.github/workflows/ci.yml](.github/workflows/ci.yml)) runs:
1. PHP syntax checks (`php -l`), Laravel Pint style check (`./vendor/bin/pint --test`), and Compose config validation.
2. Node 22 frontend asset build (`npm ci --ignore-scripts && npm run build`).
3. Fresh SQLite migration + seeding, `php artisan optimize`, `php artisan app:health`, and the full `php artisan test` suite on PHP 8.4.

---

## Production Architecture & Deployment

Production containers are built from [Dockerfile](Dockerfile) (`production` PHP 8.4-FPM + OPcache + GD JPEG/PNG/WebP target, and `web` Nginx 1.27 target) and orchestrated via [compose.prod.yaml](compose.prod.yaml):

- **`nginx`**: Serves `/assets`, `/build`, and uploaded `/storage` media with 30-day immutable caching (`docker/nginx/default.conf`), proxies PHP to `app:9000`.
- **`app`**: PHP-FPM application runtime with `CONTAINER_ROLE=app`; runs idempotent `storage:link`, migrations, and `php artisan optimize` on boot.
- **`worker`**: Long-lived Redis queue consumer (`php artisan queue:work redis --sleep=3 --tries=3 --timeout=90 --max-time=3600`) for queued transactional & payout emails.
- **`scheduler`**: Runs Laravel's scheduler (`php artisan schedule:work`) for `orders:prune-abandoned`, `queue:prune-failed`, and `queue:prune-batches`.
- **`db` & `redis`**: MySQL 8.4 and Redis 7 with health checks and persistent volumes.

### Deploying with Docker Compose

```bash
cp .env.production.example .env.production
# Set APP_KEY (php artisan key:generate --show), DB passwords, Stripe keys, MAIL_* & S3/R2 secrets
docker compose -f compose.prod.yaml --env-file .env.production up -d --build
```

### Deploying Directly on a Host / VPS

```bash
./scripts/deploy.sh
# Optional: MAINTENANCE_MODE=true WITH_SEED=false ./scripts/deploy.sh
```

[scripts/deploy.sh](scripts/deploy.sh) installs `--no-dev` Composer packages, builds Vite assets, runs `php artisan migrate --force`, refreshes `php artisan optimize`, signals workers via `queue:restart`, and validates `php artisan app:health`.

---

## Operations Runbook

### Health & Readiness Endpoints
- `GET /up` — Lightweight framework liveness probe (`200 OK`).
- `GET /api/health` — Readiness check probing Database (`SELECT 1`), Cache connectivity, and writable `storage/` directories (`200 ok` / `503 degraded`).
- `php artisan app:health [--json]` — CLI check used by container `HEALTHCHECK` and deploy gates, including `APP_KEY`, schema `migrations`, storage symlink, and GD JPEG/PNG/WebP codec availability.

### Proxy & TLS Configuration
- Set `TRUSTED_PROXIES` (in [config/trustedproxy.php](config/trustedproxy.php)) to your load balancer/reverse-proxy CIDR(s) or `*` behind Cloudflare/ALB so `X-Forwarded-Proto: https` accurately drives signed URLs and `Strict-Transport-Security`.

### Scheduled Maintenance ([routes/console.php](routes/console.php))
- `02:30` daily: `orders:prune-abandoned --hours=24` (cancels unpaid pending card checkouts and restores reserved inventory; supports `--dry-run`).
- `03:00` daily: `queue:prune-failed --hours=168`.
- `03:15` daily: `queue:prune-batches --hours=48`.

### Backups & Media
- Back up your SQL database (`mysqldump` / Postgres snapshot / SQLite `.backup`) and media storage (`storage/app/public` volume or S3/Cloudflare R2 bucket when `MEDIA_DISK=s3`).
