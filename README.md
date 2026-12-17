# MBC App Backend & CMS

Backend for the **MBC Plus** mobile app (Malawi Broadcasting Corporation). One Laravel application provides:

- **REST API** for the mobile app: accounts and OTP login, Google sign-in, live TV/radio, on-demand programs, news, comments and reactions, subscriptions and payments.
- **Web portal (CMS)** for MBC staff: dashboard, live feed monitoring, content (news, categories, TV programs), adverts, subscriptions and payments, reports, push messages and user management.
- **Real-time events** (new comments, program updates) pushed to apps through Redis and `laravel-echo-server`.

---

## Tech stack

| Area | What's used |
|---|---|
| Framework | Laravel 8 (PHP **8.2+**, required by `composer.lock`) |
| Auth | Jetstream + Fortify (portal sign-in), Sanctum (API tokens) |
| Roles | `spatie/laravel-permission` |
| Database | MySQL |
| Real-time | Redis (`predis/predis`) + `laravel-echo-server` (Socket.IO **v2**) on port 6002 |
| Payments | Airtel Money, TNM Mpamba (`app/Helpers/*Helper.php`) |
| Portal UI | Blade + Bootstrap 5 admin theme, prebuilt assets in `public/cms/` (no frontend build step) |
| Process manager | pm2 (`deploy/pm2/ecosystem.config.js`), behind nginx (`deploy/nginx/mbc-dev.conf`) |

---

## Getting started (local)

Requirements: PHP 8.2+, Composer, MySQL, Node 18+, Redis.

```bash
git clone <repo-url> mbc-backend && cd mbc-backend

composer install
cp <your-env-file> .env        # there is no .env.example; see "Configuration" below
php artisan key:generate       # only for a brand-new environment

php artisan migrate            # against your own database, never production
php artisan serve              # http://localhost:8000
```

If your default `php` is older than 8.2, call a newer binary explicitly, e.g. `php8.3 artisan serve` and `php8.3 $(which composer) install`.

For real-time events locally, also start Redis and the Echo server:

```bash
sudo systemctl enable --now redis-server
npm ci --prefix deploy/echo-server
node deploy/echo-server/node_modules/laravel-echo-server/bin/server.js start --config=laravel-echo-server.json
```

### Local development with Docker

Everything (PHP 8.3, MySQL 8, Redis, queue worker, echo server) runs in containers; you only need Docker.
On Windows, clone inside WSL (e.g. `~/code`), not on the Windows drive: a few font files in `public/css/` have `?` in their names, which Windows can't create.

```bash
cp .env.docker.example .env
docker compose build
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate                          # empty database from database/schema
docker compose run --rm app php artisan db:seed --class=LocalDevSeeder   # roles + admin@example.test / password
docker compose up -d
```

| Service | What | From your machine |
|---|---|---|
| `app` | `php artisan serve` | http://localhost:8000 (portal, `/api/...`, `/api-docs`) |
| `queue` | `php artisan queue:work` (emails, broadcasts) | restart it after code changes: `docker compose restart queue` |
| `mysql` | MySQL 8, databases `mbc` and `mbc_testing` | `127.0.0.1:3307`, root / password |
| `redis` | Redis 7 | `127.0.0.1:6380` |
| `echo` | `laravel-echo-server` | `localhost:6002` |

- Run any command in the container: `docker compose run --rm app php artisan …` (or `docker compose exec app …` while it's up).
- Tests: `docker compose run --rm app php artisan test` (uses `mbc_testing`).
- OTP codes and emails aren't sent; they're written to `storage/logs/`.
- Different ports: set `APP_PORT`, `DB_FORWARD_PORT` or `REDIS_FORWARD_PORT` in your shell or a `.env` value before `docker compose up`.
- Start over with an empty database: `docker compose down -v`.

> **Use a database close to the app.** Each query to a remote database pays the full network round trip. With a database ~200 ms away, pages take seconds and the Dashboard (≈75 queries) takes over 30 s. For development, use a local copy of the database.

---

## Configuration

All settings live in `.env`. **Never commit `.env`**; it holds database, mail and payment credentials.

### Core

| Variable | Purpose |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | Standard Laravel. Use `APP_DEBUG=false` on any shared server. |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection |
| `CACHE_DRIVER` | `redis` recommended (`file` works) |
| `SESSION_DRIVER`, `SESSION_LIFETIME` | `file` is fine on a single server |
| `QUEUE_CONNECTION` | **`redis` recommended**: emails and live events go to the background worker (`mbc-dev-queue`). `sync` = done during the request |
| `MAIL_*` | SMTP for password resets, welcome, approval and error-alert emails |
| `DASHBOARD_CACHE_MINUTES` | How long Dashboard figures are cached (default `5`; `0` = no cache). "Refresh now" on the Dashboard rebuilds them |

### Logs and error alerts

| Variable | Purpose |
|---|---|
| `LOG_CHANNEL` | Keep `stack` |
| `LOG_STACK` | `daily` (default): one file per day, `storage/logs/laravel-YYYY-MM-DD.log`. Add `,slack` to also post errors to Slack |
| `LOG_DAYS` | Days of log files kept (default `14`) |
| `LOG_LEVEL` | `info` recommended in production (`debug` is very chatty) |
| `ERROR_ALERT_EMAILS` | Comma-separated addresses that get an email for every unexpected error (500s, failed jobs…). Not for 404/403/validation |
| `ERROR_ALERT_THROTTLE_MINUTES` | The same error is emailed at most once per this many minutes (default `30`) |
| `LOG_SLACK_WEBHOOK_URL`, `LOG_SLACK_LEVEL` | Slack incoming-webhook URL and minimum level (default `error`) when `LOG_STACK` includes `slack` |

### Real-time broadcasting

| Variable | Value |
|---|---|
| `BROADCAST_DRIVER` | `redis` to push live events (`log` only writes them to the log) |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` | Redis connection |
| `REDIS_CLIENT` | `predis` (no PHP Redis extension needed) |
| `REDIS_PREFIX` | **Leave empty.** A prefix renames broadcast channels (e.g. `MBC_database_comments`), so apps stop receiving events. |

### Media storage (S3)

All uploads (profile photos, news images, program videos and thumbnails, category images, adverts) go through `App\Services\MediaStorage`. It saves the file and stores its **full URL** in the database; apps load that URL as is.

| Variable | Purpose |
|---|---|
| `MEDIA_DISK` | `uploads` (default) = `public/uploads` on this server; `s3` = the S3 bucket |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` | Keys of the IAM user limited to the bucket (`deploy/s3/iam-policy.json`) |
| `AWS_DEFAULT_REGION`, `AWS_BUCKET` | e.g. `af-south-1`, `mbc-plus-media` |
| `AWS_URL` | The CloudFront address, e.g. `https://dxxxx.cloudfront.net`. Saved URLs start with this. |

S3 folders: `users/avatars`, `news`, `programs/videos`, `programs/thumbnails`, `categories`, `subcategories`, `adverts/video`, `adverts/radio`, `adverts/promo`. The bucket is private; files are only readable through CloudFront.

Moving existing files (run on the server that holds `public/uploads`):

```bash
php artisan media:migrate-to-s3 --dry-run   # report only
php artisan media:migrate-to-s3             # copy to S3 and update the URLs (local files are kept)
```

### App behaviour and integrations

| Variable | Purpose |
|---|---|
| `OTP_EMAIL_ENABLED`, `OTP_SMS_ENABLED`, `OTP_IN_APP_ENABLED` | Which OTP channels the app may use |
| `OTP_RETURN_IN_RESPONSE` | Local development only (`APP_ENV=local`): include the OTP code in the API response. Ignored everywhere else; codes are only sent by SMS/email/push. |
| `DENY_ACCESS` | When true, new app registrations are refused |
| `FORCE_INTERNATIONAL_USER_EMAIL` | When true, users outside Malawi must give an email to register |
| `GOOGLE_CLIENT_IDS` | Allowed Google OAuth client IDs for Google sign-in (comma-separated) |
| `SUBSCRIPTION_ENABLED` | Turns paid subscriptions on or off |
| `AIRTEL_MONEY_ID`, `AIRTEL_MONEY_SECRET`, `AIRTEL_MONEY_AUTH_URL`, `AIRTEL_MONEY_PUSH_URL`, `AIRTEL_MONEY_SANDBOX`, `AIRTEL_MONEY_DISABLED` | Airtel Money payments |
| `MPAMBA_ACCESS_TOKEN`, `MPAMBA_API_CALLER`, `MPAMBA_PUSH_URL`, `MPAMBA_SANDBOX`, `MPAMBA_SANDBOX_ENABLED`, `MPAMBA_DISABLED` | TNM Mpamba payments |
| `FIREBASE_MESSAGING_PROJECT_ID`, `FIREBASE_MESSAGING_ACCESS_TOKEN` | Firebase push notifications |
| `HEADER_DESCRIPTION`, `HEADER_KEYWORDS`, `HEADER_CANONICAL` | Page meta tags |
| `COMPANY_NAME`, `COMPANY_WEBSITE`, `COMPANY_MOTO`, `DEVELOPER`, `DEVELOPER_WEBSITE`, `POWERED_BY` | Footer and branding text |

The payment and Firebase variables are read by the code but may be missing from a fresh `.env`. Set them before enabling payments or push notifications on a new server.

> **Config and routes can be cached** (`php artisan optimize`). All `.env` values are read in `config/` (app-specific ones in `config/mbc.php`); code uses `config()`, never `env()`. **After editing `.env` on a server, run `php artisan optimize` again**, otherwise the old values stay in use.

---

## Deploying (nginx + PHP-FPM, pm2 for background processes)

Production runs on **EC2 with RDS**. nginx serves the app through **PHP-FPM**; pm2 only runs the background processes (queue worker, echo server).

| Piece | Config |
|---|---|
| PHP-FPM pool (workers, 512 MB uploads, 300 s timeouts) | `deploy/php-fpm/mbc-backend.conf` |
| nginx, own domain (e.g. portal.mbc.mw) | `deploy/nginx/portal-fpm.conf` |
| nginx, dev server under `/mbc-dev-backend/` | `deploy/nginx/mbc-dev-fpm.conf` |
| Queue worker + echo server | `deploy/pm2/ecosystem.config.js` (`mbc-dev-queue`, `mbc-dev-echo`) |

**First time (Ubuntu; use the server's PHP version, 8.2+):**

```bash
# PHP-FPM + extensions, Redis
sudo apt install -y php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
                    php8.3-gd php8.3-zip php8.3-bcmath php8.3-intl redis-server
sudo systemctl enable --now redis-server

# App in /var/www/mbc-backend, owned by the PHP-FPM user (www-data can't read /root)
sudo mkdir -p /var/www && sudo git clone <repo-url> /var/www/mbc-backend
cd /var/www/mbc-backend
sudo -u www-data composer install --no-dev --optimize-autoloader   # or run as root, then chown
# create .env (see Configuration), then:
sudo chown -R www-data:www-data /var/www/mbc-backend
sudo chmod -R ug+rwX storage bootstrap/cache

# PHP-FPM pool
sudo cp deploy/php-fpm/mbc-backend.conf /etc/php/8.3/fpm/pool.d/
sudo systemctl restart php8.3-fpm

# nginx (pick the file for this server; see the comments at the top of each)
sudo cp deploy/nginx/portal-fpm.conf /etc/nginx/sites-available/mbc-portal
sudo ln -s /etc/nginx/sites-available/mbc-portal /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx

# background processes
npm ci --prefix deploy/echo-server
pm2 start deploy/pm2/ecosystem.config.js --only mbc-dev-queue
pm2 start deploy/pm2/ecosystem.config.js --only mbc-dev-echo
pm2 save
```

**Every update** (after `git pull`):

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate:status              # run `php artisan migrate --force` only if something is pending
php artisan optimize:clear
php artisan optimize                    # caches config + routes (re-run after any .env change)
php artisan view:cache
npm ci --prefix deploy/echo-server      # only if deploy/echo-server changed
sudo systemctl reload php8.3-fpm        # pick up new code
pm2 restart mbc-dev-queue mbc-dev-echo  # workers keep old code in memory until restarted
```

**Moving an existing server from the built-in server (pm2 `mbc-dev-backend` on :5000) to PHP-FPM:** set up the pool and the nginx file above, swap the nginx include (for the dev server: `mbc-dev-fpm.conf` instead of the backend part of `mbc-dev.conf`), reload nginx, check the site, then `pm2 delete mbc-dev-backend && pm2 save`. To roll back, restore the old include and `pm2 start … --only mbc-dev-backend`.

The scheduler (HLS jobs, log clean-up) needs cron: `* * * * * cd /var/www/mbc-backend && php artisan schedule:run >> /dev/null 2>&1`.

**Logs:** `storage/logs/laravel-YYYY-MM-DD.log` (old days are deleted automatically), PHP-FPM errors in `/var/log/php-fpm-mbc-backend.error.log`, slow requests (>10 s) in `/var/log/php-fpm-mbc-backend.slow.log`, workers via `pm2 logs`. A large old `storage/logs/laravel.log` from before daily logs can be compressed or deleted.

pm2 apps defined in `deploy/pm2/ecosystem.config.js`:

| App | What it runs | When needed |
|---|---|---|
| `mbc-dev-queue` | `artisan queue:work` | When `QUEUE_CONNECTION=redis` (recommended) |
| `mbc-dev-echo` | `laravel-echo-server` on port 6002 | When `BROADCAST_DRIVER=redis` |
| `mbc-dev-backend` | PHP's built-in server on `127.0.0.1:5000` | **Legacy**: only if not using PHP-FPM |
---

## Real-time events

Events implementing `ShouldBroadcast` (in `app/Events/`) are published to Redis. `laravel-echo-server` relays them to Socket.IO clients.

```
Laravel event → Redis → laravel-echo-server (:6002) → mobile app / browser
```

- Public channels in use include `comment`, `comments`, `NewMessage` and `user.{id}`.
- **Clients must use a Socket.IO v2-compatible client** (Laravel Echo with `broadcaster: 'socket.io'`). Socket.IO v3/v4 clients can't connect to `laravel-echo-server` 1.6.
- Apps must be able to reach port 6002. Open it in the firewall, or proxy it through nginx.
- Echo server settings: `laravel-echo-server.json`. If Redis has a password, add it under `databaseConfig.redis.password`.

Quick check that Redis is up: `redis-cli ping` should print `PONG`.

---

## Web portal

Staff sign in at `/login`; accounts without a portal role (e.g. app users) are refused, and there is no public sign-up. Every portal page is restricted to the roles below in `routes/web.php` (not just hidden in the menu), and deletes use HTTP `DELETE` with CSRF protection. What each role can use:

| Role | Access |
|---|---|
| **Super Admin** | Everything, including Reports, Push Messages and User Management |
| **Commercial Department** | Subscriptions, Payments, Video Adverts |
| **Newsroom** | News, Categories |
| **Production** | TV Programs |
| **News Editor** | Approves News; also sees the News pages |
| **Programmes Approver** | Approves TV programs; also sees TV Programs |
| **Commercial Approver** | Approves adverts; also sees the Commercial pages |

Everyone signed in also sees Dashboard, Live Feed Monitor and Comments.

### Approvals

Content made by department staff must be approved by that department's approver before it shows in the app (`App\Services\Approvals`, page: **Approvals**).

| Department | Staff role | Approver role | Content |
|---|---|---|---|
| News | Newsroom | News Editor | News articles |
| Programmes | Production | Programmes Approver | TV programs |
| Commercial | Commercial Department | Commercial Approver | Video, radio and promo adverts |

- **New item by staff** → *Pending approval*, hidden from the app. The approver is emailed.
- **Edit by staff** → *Changes pending*, stays visible; the approver sees what changed.
- **Approve** → visible in the app. **Send back** (reason required) → hidden until fixed; the submitter is emailed the reason.
- Approvers and Super Admins publish directly. If a department has no approver yet, Super Admins are emailed.
- The app API only returns items that are approved (or approved with changes under review). Other roles in the database (`Mobile App User`, and `Mobile Admin` / `Customer` on the `Mobile` guard) belong to app users, not staff.

**Adding staff** (Super Admin → User Management → Staff Accounts):

- **New person:** fill in "Add a staff member".
- **Someone who already uses the app:** use "Grant access to an existing account". They keep their app account and sign in with their existing password.

No email is sent when an account is created; share the sign-in details yourself, or ask the person to use **Forgot password** on the login page.

---

## API

- Routes: `routes/api.php` (Sanctum token auth).
- Swagger / OpenAPI docs: open `/api-docs` in the portal (staff only; set `API_DOCS_PUBLIC=true` to open it to anyone, e.g. on the dev server). The spec is `docs/api/openapi.yaml`, so update it when you add or change an endpoint.
- Postman collection: `postman/MBC-API.postman_collection.json`.
- Sample payment requests: `Requests/payments.http`.

---

## Project layout

```
app/Http/Controllers/        Portal and API controllers
app/Http/Controllers/Concerns/  Shared controller logic (e.g. advert listings)
app/Helpers/                 Helper, UserSession, payment providers (Airtel Money, Mpamba)
app/Events/, app/Listeners/  Broadcast events
resources/views/             Blade views
  layouts/                   Portal layout (app), sign-in layout (guest), side menu, top bar
  partials/                  Shared UI pieces: stat cards, search bar, delete confirmation…
public/cms/                  Prebuilt admin theme assets
public/images/               Logos (MBC_LOGO.png white text, MBC_LOGO_COLOR.png for light backgrounds)
app/Services/MediaStorage.php  Saves/deletes uploaded media (local or S3) and builds its URLs
deploy/                      nginx, pm2, echo-server and S3 (IAM policy, CORS) configs
```

---

## Tests

```bash
php artisan test
```

Tests run against a **throwaway local MySQL database `mbc_testing`** (127.0.0.1:3306, root/password), never your real one: `RefreshDatabase` drops every table. `phpunit.xml` forces the database name and safe settings (array mail/cache, sync queue, no SMS), and `tests/TestCase.php` refuses to run unless the database is local and named `*_testing`. The structure comes from `database/schema/mysql-schema.sql` (loaded automatically); regenerate it if tables change outside migrations.

Quick local database:

```bash
docker run -d --name mbc-test-mysql -e MYSQL_ROOT_PASSWORD=password -e MYSQL_DATABASE=mbc_testing -p 127.0.0.1:3306:3306 mysql:8.0
```

Different host/port? Copy `phpunit.xml` to `phpunit.local.xml` (git-ignored), change `DB_HOST`/`DB_PORT` (add `force="true"`), and run `vendor/bin/phpunit -c phpunit.local.xml`.

**CI:** `.github/workflows/tests.yml` runs the suite on every push and pull request (GitHub Actions, PHP 8.2, MySQL 8 service).

What's covered includes: role-based access to every portal area, staff-only sign-in, DELETE-only deletes, the approval workflow end to end (incl. app API visibility and emails), media storage (local and S3), the activity log, OTP codes never returned by the API, Dashboard caching and error alerts.
---

## Known issues

- `config/recaptcha.php` and the `RECAPTCHA_*` variables are leftovers; the reCAPTCHA package isn't installed.
