# WearDay Production Deployment & Hosting Guide

## 1. Runtime Requirements (Dual-Runtime Architecture)
- **PHP `>= 8.2`** with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`
- **MySQL `8.0+` / MariaDB `10.4+`**
- **Node.js `20+` (`24.x` tested)** to run `next start resources/js` (required for Next.js App Router SSR & `/api/revalidate`)
- **Supervisor** (or systemd) for `php artisan queue:work` and `npm run start`
- **Cron** for `php artisan schedule:run` every minute

## 2. Production Environment Checklist (`.env` — Never Commit Secrets)
- `APP_ENV=production`, `APP_DEBUG=false`
- `APP_URL=https://api.yourdomain.com` (or `https://yourdomain.com`), `FRONTEND_URL=https://yourdomain.com`
- `CORS_ALLOWED_ORIGINS=https://yourdomain.com`
- `SANCTUM_STATEFUL_DOMAINS=yourdomain.com`
- `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION=tls`, `MAIL_FROM_ADDRESS`
- `QUEUE_CONNECTION=database`
- `REVALIDATION_SECRET=<strong-random-secret>` (matching Next.js `.env.local` / runtime env)
- `NEXT_PUBLIC_API_BASE_URL=https://yourdomain.com/api/v1`

## 3. Scheduled Commands (`routes/console.php`) & Queue Worker Modes
- `queue:work --stop-when-empty --tries=3 --timeout=30 --max-time=50` (every minute, `withoutOverlapping(2)` — drains queued emails/jobs on cron-only shared hosting such as Hostinger where Supervisor is unavailable)
- `notifications:process-push-outbox --limit=50` (every minute, `withoutOverlapping(2)`)
- `ecommerce:release-expired-reservations` (every 10 minutes)
- `ecommerce:cancel-expired-orders` (every 10 minutes)
- `ecommerce:check-low-stock` (hourly)
- `blog:publish-scheduled` (every minute)
- `ecommerce:reconcile-refunds` (every 5 minutes)

### Shared Hosting (Cron-Only, e.g. Hostinger) vs. VPS (Supervisor)
- **Shared Hosting:** Configure a single 1-minute cron (`* * * * * cd /path/to/wearday && php artisan schedule:run >> /dev/null 2>&1`). `schedule:run` invokes `queue:work --stop-when-empty --tries=3 --timeout=30 --max-time=50` safely without overlapping.
- **VPS / Dedicated Server:** Optionally run persistent workers via `deploy/supervisor/wearday-worker.conf` alongside `schedule:run`.
- **Failed Jobs Inspection & Retry:** Run `php artisan queue:failed` to inspect `failed_jobs` and `php artisan queue:retry <uuid|all>` after resolving transient SMTP/provider issues.

## 4. Migration Safety Gate
Before running `php artisan migrate --force` on production, follow the 12-step Migration Execution Gate (clone -> migrate -> rollback -> migrate -> `mysqldump` backup -> migrate).
