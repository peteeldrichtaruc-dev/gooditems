# Deploying Gooditems

This guide covers a production setup on a **VPS in Singapore managed with Laravel Forge**. For a single AWS EC2 server running everything with Docker Compose (simpler, good for a demo or a small launch), see [`DEPLOYMENT-EC2.md`](DEPLOYMENT-EC2.md). It also lists the outside services the app needs and what to check before going live. Local development uses Docker instead (see `CLAUDE.md`). The production server runs the same pieces without containers.

> Forge, Cloudflare, Sentry and PayMongo change their screens from time to time. Where this guide names a menu, look for the closest match.

---

## 1. What runs where

| Piece | Production | Local (Docker) |
|---|---|---|
| Web server | nginx (Forge) behind Cloudflare | `nginx` container |
| PHP | PHP-FPM 8.4 | `app` container |
| Queue worker | Forge daemon (Supervisor): `queue:work` | `queue` container |
| Scheduler | Forge scheduler (cron): `schedule:run` every minute | `scheduler` container (`schedule:work`) |
| SSR server | Forge daemon (Supervisor): `inertia:start-ssr` | `ssr` container |
| Database | Managed MySQL 8 (Singapore), with automatic backups | `mysql` container |
| Uploads | Cloudflare R2 bucket (`MEDIA_DISK=r2`) | `storage/app/public` (`MEDIA_DISK=public`) |
| Email | An SMTP provider (Postmark, Amazon SES ap-southeast-1, Resend…) | Mailpit |
| Errors | Sentry | `storage/logs/laravel.log` |

All four long-running processes must run: PHP-FPM, the queue worker, the scheduler and the SSR server.
- **Queue worker:** sends every email, makes image copies and sends refunds. Without it, none of these happen.
- **Scheduler:** expires unpaid online orders every minute.
- **SSR server:** renders pages for search engines and the first page load. If it stops, pages still work, but they're rendered in the browser only.

## 2. Accounts to set up first

1. **Domain on Cloudflare.**
   - **DNS:** proxied (orange cloud) records for the site.
   - **SSL/TLS:** set the mode to **Full (strict)**.
2. **Cloudflare Turnstile:** a widget for the production domain. Note its site key and secret key; the test keys only work locally.
3. **Cloudflare R2:**
   - A bucket, e.g. `gooditems-media`. Give it a public address with a **custom domain** such as `media.<your-domain>`; avoid the rate-limited `r2.dev` address.
   - An API token with *Object Read & Write* on that bucket only.
   - A second bucket for backups (section 9).
4. **Sentry:** a Laravel (PHP) project. Note its DSN.
5. **Email provider:** verify the sending domain with SPF, DKIM and DMARC records in Cloudflare DNS.
6. **PayMongo:** a live account, once it's approved (section 8).
7. **Server and database:**
   - **Server:** a Forge server in Singapore, for example DigitalOcean `sgp1` or AWS `ap-southeast-1`, with at least 2 GB RAM. Image resizing and the SSR server both need memory.
   - **Database:** a managed MySQL 8 database in the same region, with daily backups switched on.

## 3. Server requirements

- **PHP 8.4** with `gd` (with WebP), `exif`, `intl`, `bcmath`, `pdo_mysql`, `zip`, `pcntl` and `opcache`. Check the important ones:
  ```sh
  php -r 'var_dump(gd_info()["WebP Support"], function_exists("exif_read_data"));'
  ```
  Both must print `bool(true)`.
- **Node.js 22 LTS or newer**, which builds the assets and runs the SSR server.
- **Composer 2.**
- **nginx:**
  - `client_max_body_size 20m;` in the site's config. Product photos can be up to 5 MB each, and a form can hold several.
  - **Real visitor addresses behind Cloudflare.** Rate limits work per visitor address, so nginx must pass the visitor's real IP instead of Cloudflare's. Add `real_ip_header CF-Connecting-IP;`, plus one `set_real_ip_from` line for each range at https://www.cloudflare.com/ips/. Then firewall ports 80 and 443 to Cloudflare's ranges, so nobody can reach the server directly and fake the header.
- **No static `robots.txt`.** Laravel serves it, and it differs between production and other environments. Forge's default site config already passes unknown paths to Laravel.

## 4. First deploy

1. **Create the site** in Forge for the domain, from this repository's `main` branch.
2. **Environment:** fill in the site's `.env` from section 5.
3. **Deploy script:** set it to the one in section 6, then deploy.
4. **Once only:**
   ```sh
   php artisan key:generate --force       # only if APP_KEY is still empty
   php artisan migrate --force
   ```
   Don't run `storage:link` or `db:seed`. Uploads live on R2, and the seeders create demo data with `password` passwords.
5. **First admin account:** register on the site, then promote yourself in `php artisan tinker`:
   ```php
   App\Models\User::where('email', 'you@example.com')->update(['role' => 'admin', 'email_verified_at' => now()]);
   ```
6. **Daemons** (Forge › Daemons, run as the site user, in the site's directory):
   - Queue: `php artisan queue:work --tries=3 --sleep=3 --max-time=3600`
   - SSR: `php artisan inertia:start-ssr`
7. **Scheduler:** in Forge › Scheduler, add `php artisan schedule:run` every minute. It runs `orders:expire-unpaid` and `problems:escalate-overdue` every minute and `problems:confirm-refunds` hourly.
   - **Changing a legal document after launch:** edit its `version` and `effective` date in `resources/legal`, deploy, then run `php artisan legal:announce <document> <YYYY-MM-DD>` to email accounts (at least 7 days ahead, 14 for `seller-terms`).
8. **Uptime:** point an uptime monitor (Forge's heartbeat, Better Stack or UptimeRobot) at `https://<your-domain>/up`. It returns 200 only when the app and the database both answer.

## 5. Production `.env`

Start from `.env.example`, then change these:

```ini
APP_NAME=Gooditems
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<your-domain>
APP_KEY=                       # php artisan key:generate

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=info
LOG_DAILY_DAYS=14

DB_CONNECTION=mysql
DB_HOST=<managed database host>
DB_PORT=<port>
DB_DATABASE=gooditems
DB_USERNAME=<user>
DB_PASSWORD=<password>
# Managed MySQL usually requires TLS; follow the provider's Laravel notes if it does.

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_HOST=<provider host>
MAIL_PORT=587
MAIL_USERNAME=<user>
MAIL_PASSWORD=<password>
MAIL_FROM_ADDRESS="hello@<your-domain>"
MAIL_FROM_NAME="${APP_NAME}"

MEDIA_DISK=r2
MEDIA_URL=https://media.<your-domain>
R2_ACCESS_KEY_ID=<token key>
R2_SECRET_ACCESS_KEY=<token secret>
R2_BUCKET=gooditems-media
R2_ENDPOINT=https://<account id>.r2.cloudflarestorage.com

INERTIA_SSR_URL=http://127.0.0.1:13714

TURNSTILE_ENABLED=true
TURNSTILE_SITE_KEY=<production site key>
TURNSTILE_SECRET_KEY=<production secret>

PAYMONGO_SECRET_KEY=<sk_live_… once live; sk_test_… on staging>
PAYMONGO_WEBHOOK_SECRET=<shown by PayMongo when the webhook is registered>
PAYMONGO_PAYMENT_WINDOW=30
# Online methods (card, gcash, paymaya, grab_pay, qrph, dob, dob_ubp, billease), each activated on the PayMongo account:
PAYMONGO_METHODS=gcash,paymaya,card

# The "Designed and built by …" footer line (empty CREDIT_NAME hides it):
CREDIT_NAME="Pete Eldrich Taruc"
CREDIT_URL=https://www.peteeldrichtaruc.dev/

SENTRY_LARAVEL_DSN=<from the Sentry project>
SENTRY_TRACES_SAMPLE_RATE=0

CSP_ENFORCE=false              # true after the CSP check in section 7
```

`.env.example` is the source of truth for key names. `VITE_` values (only `VITE_APP_NAME` today) are built into the JavaScript, so change them before a deploy, not after.

## 6. Deploy script (every deploy)

```sh
cd $FORGE_SITE_PATH
git pull origin $FORGE_SITE_BRANCH

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

npm ci
npm run build          # client assets (public/build) and the SSR bundle (bootstrap/ssr)

php artisan migrate --force
php artisan optimize   # caches config, routes, events and views

php artisan queue:restart      # workers finish their job, then restart on the new code
php artisan inertia:stop-ssr   # Supervisor starts it again with the new bundle

( flock -w 10 9 || exit 1
    echo 'Restarting FPM...'; sudo -S service $FORGE_PHP_FPM reload ) 9>/tmp/fpmlock
```

**Migrations:**
- Migrations only go forward. Never edit one that has run in production; add a new one.
- Before a risky migration (one that drops or rewrites data), take a database snapshot.

**Rolling back:** revert the commit, push and deploy again. If a migration has to be undone, restore the snapshot.

## 7. Security headers and the Content-Security-Policy

`App\Http\Middleware\SecurityHeaders` sends these on every page:
- `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` and `Cross-Origin-Opener-Policy`;
- HSTS (production, over HTTPS);
- a Content-Security-Policy with a fresh nonce on each request.

The policy allows only this site, Cloudflare Turnstile (`challenges.cloudflare.com`), and the media address from `MEDIA_URL`.

**Going live with the policy:**
1. Ship with `CSP_ENFORCE=false`. Browsers then report what the policy *would* block, without blocking it.
2. For about a week, read the reports in `storage/logs/csp-YYYY-MM-DD.log`. Browser extensions cause some reports; ignore those (`chrome-extension://`, `moz-extension://`).
3. Each report from our own pages points to something real: fix the page, or add the source to the policy in `SecurityHeaders`.
4. Once the log only has extension noise, set `CSP_ENFORCE=true` and run `php artisan optimize`.

**HSTS:** it's on in production and makes browsers refuse plain HTTP for a year. Only add the domain to the browser preload list once every subdomain serves HTTPS.

## 8. PayMongo: going live

1. **Business name:** in PayMongo's dashboard, set the business name and logo. The checkout page currently shows "--" in place of the name.
2. **Webhook:** register `https://<your-domain>/webhooks/paymongo` for these events:
   - `checkout_session.payment.paid`;
   - `payment.refund.updated`.

   Put the webhook secret PayMongo shows into `PAYMONGO_WEBHOOK_SECRET`.
3. **Confirm the signature format.** PayMongo's documentation page for signatures was missing when the check was built, so do this with **test keys first**, on a staging copy of the site:
   - pay a small online order;
   - confirm the webhook arrives and the order turns "Paid" (Sentry and `laravel.log` show any 401 from the signature check);
   - cancel one parcel and confirm the refund is recorded.
4. **Switch to live keys:** change to the `sk_live_` key and the live webhook's secret, run `php artisan optimize`, and place one real order with a small amount.

## 9. Backups and restoring

**Database:**
- Use the managed database's automatic daily backups, kept at least 7 days. Point-in-time recovery is better if the plan has it.
- Once a month, restore the latest backup into a new database and open the admin overview against it, so you know restoring works.

**Uploads (R2):**
- R2 doesn't keep old versions, so copy the bucket every night to the backup bucket with `rclone`, from a Forge scheduled job (daily, 03:00):
  ```sh
  rclone sync r2:gooditems-media r2:gooditems-media-backup --fast-list
  ```
- Configure an `r2` remote in rclone with a token that can read the media bucket and write the backup bucket.
- `sync` mirrors deletions too. For deeper history, copy into dated folders instead, for example `r2:gooditems-media-backup/$(date +%F)` once a week, and prune old folders.

**Restoring:**
1. **Database:**
   - restore the backup as a new database;
   - point `DB_*` at it;
   - run `php artisan optimize`.
2. **Uploads:** `rclone sync r2:gooditems-media-backup r2:gooditems-media`.
3. **Missing image copies:** if any are missing, `php artisan images:variants` queues them again.
4. **Check:** after a restore, open a product page, an order and the admin overview.

**Also keep:** the production `.env` in a password manager. It holds `APP_KEY`, which encrypts payout account numbers, and a database backup is useless without it.

## 10. Watching it

- **Errors:** Sentry. It's on when `SENTRY_LARAVEL_DSN` is set, and sends no personal data by default. Turn on email alerts for new issues.
- **Logs:**
  - `storage/logs/laravel-YYYY-MM-DD.log`, kept 14 days;
  - CSP reports in `storage/logs/csp-*.log`, also kept 14 days;
  - Forge shows both.
- **Failed jobs:** emails, refunds and image copies that failed three times end up in `php artisan queue:failed`.
  - `queue:retry all` retries them once the cause is fixed.
  - A refund that keeps failing needs a person: check it in PayMongo.
- **Uptime:** the `/up` monitor from section 4.
- **Search engines:**
  - submit `https://<your-domain>/sitemap.xml` in Google Search Console;
  - run a product page through Google's Rich Results Test once.

## 11. Before launch checklist

- [ ] `APP_ENV=production` and `APP_DEBUG=false`. An error page shows no stack trace.
- [ ] `https://<your-domain>/robots.txt` lists the private areas and the sitemap, not `Disallow: /`.
- [ ] The Turnstile production keys work on sign-up, login and checkout.
- [ ] Uploading a product photo puts it on R2, and its `-400.webp` copy appears within a minute (the queue is running).
- [ ] `MAIL_FROM_ADDRESS` is on the real domain (not `.test`), and a test email arrives from it with SPF and DKIM passing.
- [ ] In Admin › Settings: Gooditems' real GCash and bank details under "Where stores pay what they owe" (the seeded ones are placeholders), and the Cash on Delivery limit checked.
- [ ] The PayMongo steps in section 8 are done.
- [ ] `/up` is monitored, Sentry has received a test event (`php artisan sentry:test`), and the database backups are on.
- [ ] The R2 backup job ran once and the backup bucket has files.
- [ ] The CSP log has been read, and `CSP_ENFORCE=true` is planned.
- [ ] The demo seeders were never run in production: no `@gooditems.test` accounts exist.
