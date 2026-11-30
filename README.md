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

> **Use a database close to the app.** Each query to a remote database pays the full network round trip. With a database ~200 ms away, pages take seconds and the Dashboard (≈75 queries) takes over 30 s. For development, use a local copy of the database.

---

## Configuration

All settings live in `.env`. **Never commit `.env`**; it holds database, mail and payment credentials.

### Core

| Variable | Purpose |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | Standard Laravel. Use `APP_DEBUG=false` on any shared server. |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection |
| `CACHE_DRIVER`, `SESSION_DRIVER`, `SESSION_LIFETIME`, `QUEUE_CONNECTION` | Currently `file` / `file` / `sync` |
| `MAIL_*` | SMTP used for password-reset emails and account-deletion confirmations |
| `LOG_CHANNEL`, `LOG_LEVEL` | Logging (`storage/logs/laravel.log`) |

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

> **Don't run `php artisan config:cache` or `route:cache`.** Views call `env()` directly, which returns empty once config is cached (titles and branding disappear), and some routes are closures, which `route:cache` can't handle.

---

## Deploying (server with pm2 + nginx)

The server runs the app with PHP's built-in server on `127.0.0.1:5000` under pm2. nginx forwards `/mbc-dev-backend/` to it (see `deploy/nginx/mbc-dev.conf`).

**First time:**

```bash
sudo apt install -y redis-server && sudo systemctl enable --now redis-server
composer install --no-dev --optimize-autoloader
npm ci --prefix deploy/echo-server
# create .env (see Configuration)
pm2 start deploy/pm2/ecosystem.config.js --only mbc-dev-backend
pm2 start deploy/pm2/ecosystem.config.js --only mbc-dev-echo
pm2 save
```

**Every update** (after `git pull`):

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate:status              # run `php artisan migrate --force` only if something is pending
php artisan optimize:clear
php artisan view:cache
npm ci --prefix deploy/echo-server      # only if deploy/echo-server changed
pm2 restart mbc-dev-backend mbc-dev-echo
```

If the server's default `php` is older than 8.2: `PHP_BIN=/usr/bin/php8.3 pm2 restart mbc-dev-backend --update-env`.

Make sure the user pm2 runs as can write to `storage/` and `bootstrap/cache/`.

pm2 apps defined in `deploy/pm2/ecosystem.config.js`:

| App | What it runs | When needed |
|---|---|---|
| `mbc-dev-backend` | Laravel on `127.0.0.1:5000` | Always |
| `mbc-dev-echo` | `laravel-echo-server` on port 6002 | When `BROADCAST_DRIVER=redis` |
| `mbc-dev-queue` | `artisan queue:work` | Only if `QUEUE_CONNECTION` isn't `sync` |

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

Staff sign in at `/login`. What they see depends on their role:

| Role | Access |
|---|---|
| **Super Admin** | Everything, including Reports, Push Messages and User Management |
| **Commercial Department** | Subscriptions, Payments, Video Adverts, Radio Adverts |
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

`phpunit.xml` doesn't set a test database, so tests run against the database in `.env`. Point them at a disposable database before running, never production.

---

## Known issues

- **Public registration is enabled** (`Features::registration()` in `config/fortify.php`), so anyone can create an account at `/register`.
- **Portal sign-in doesn't require a staff role**, so mobile app users can sign in to the portal and see the Overview pages.
- The Dashboard runs ~75 queries per load; caching its numbers would make it much faster.
- The in-app OTP push notification (`OTP_IN_APP_ENABLED`) shows a fixed code (`123456`) instead of the real one; email and SMS OTPs are correct (`UserController`, registration).
- `config/recaptcha.php` and the `RECAPTCHA_*` variables are leftovers; the reCAPTCHA package isn't installed.
