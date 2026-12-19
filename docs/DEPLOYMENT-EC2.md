# Deploying Gooditems on one AWS EC2 server

This guide puts the whole app on **one EC2 server with Docker Compose**: good for a demo, a staging site or a small launch. It assumes you work from **Windows** and have never set up a server before.

Once it runs, [`CI-CD.md`](CI-CD.md) sets up GitHub Actions to test every push and deploy `main` automatically.

The alternative, a Forge-managed server with managed MySQL and R2, is in [`DEPLOYMENT.md`](DEPLOYMENT.md). That guide also covers the outside services (Turnstile, R2, Sentry, email, PayMongo live keys) and the launch checklist, which apply here too.

> AWS changes its screens from time to time. Where this guide names a button, look for the closest match.

---

## 1. What runs on the server

Everything is defined in `compose.prod.yaml` and built on the server from the repository (no image registry).

| Container | What it does |
|---|---|
| `caddy` | The only one open to the internet (ports 80 and 443). Gets and renews the HTTPS certificate from Let's Encrypt and passes requests to nginx. |
| `nginx` | Serves the built files and uploads, and sends everything else to PHP. |
| `app` | PHP-FPM: the Laravel app. |
| `queue` | Sends emails, makes image copies, sends refunds. |
| `scheduler` | Runs the scheduled jobs (expiring unpaid orders, problem escalations…). |
| `ssr` | Renders pages on the server for search engines and the first load. |
| `mysql` | The database. Not reachable from outside the server. |

Data that must survive a restart lives in Docker volumes: `mysql` (the database), `uploads` (logos, banners, product photos), `logs`, and `caddy_data` (the HTTPS certificate).

## 2. Launch the server

In the AWS console, pick the region closest to your shoppers (**Asia Pacific (Singapore)**), then:

1. **EC2 › Instances › Launch instance**
    - **Name:** `gooditems`.
    - **Image:** Ubuntu Server 24.04 LTS (64-bit x86).
    - **Instance type:** `t3.small` (2 GB memory) or larger. A `t3.micro` (1 GB) runs out of memory building the front end.
    - **Key pair:** *Create new key pair*, type RSA, format `.pem`. Save the file, for example to `C:\Users\<you>\.ssh\gooditems.pem`. You can't download it again.
    - **Network settings › Security group:** allow **SSH** from *My IP*, and **HTTPS** and **HTTP** from *Anywhere*.
    - **Storage:** 30 GB gp3.
2. **EC2 › Elastic IPs › Allocate Elastic IP address**, then **Actions › Associate** it with the instance. This address stays the same when the server restarts.

### Your domain

If you have a domain, add an **A record** pointing to the Elastic IP (with Cloudflare, set it to *DNS only*, the grey cloud, so Caddy can get its certificate).

No domain yet? [sslip.io](https://sslip.io) gives you one for free that points at any IP. For the Elastic IP `13.250.10.20`, use:

```
gooditems.13-250-10-20.sslip.io
```

(the IP with dots turned into dashes). Nothing to register; it works straight away.

## 3. Connect from Windows

Windows 10 and 11 include an SSH client. Open **PowerShell** and first make the key file private (SSH refuses keys anyone else can read):

```powershell
icacls "$env:USERPROFILE\.ssh\gooditems.pem" /inheritance:r /grant:r "$($env:USERNAME):R"
```

Then connect, with your Elastic IP:

```powershell
ssh -i "$env:USERPROFILE\.ssh\gooditems.pem" ubuntu@13.250.10.20
```

Type `yes` the first time. Everything from here on runs **on the server**, in that SSH window.

## 4. Prepare the server (once)

### Updates and Docker

```bash
sudo apt update && sudo apt upgrade -y

# Docker's own packages (newer than Ubuntu's)
sudo apt install -y ca-certificates curl git
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo $VERSION_CODENAME) stable" \
  | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

# Use docker without sudo
sudo usermod -aG docker ubuntu
```

Log out (`exit`) and connect again, then check: `docker compose version` should print a version.

### A 2 GB swap file

Building the front end needs more memory than a small server has. Swap lets it borrow some disk:

```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
free -h   # "Swap: 2.0Gi"
```

### A read-only deploy key for the private repository

The server needs to read the code from GitHub, and nothing more. Create a key on the server:

```bash
ssh-keygen -t ed25519 -C "gooditems-server" -f ~/.ssh/github_deploy -N ""
cat ~/.ssh/github_deploy.pub
```

Copy the line it prints. On GitHub, open the repository › **Settings › Deploy keys › Add deploy key**, paste it, name it `gooditems-server`, and leave **Allow write access unticked**.

Tell SSH to use it for GitHub:

```bash
cat >> ~/.ssh/config <<'EOF'
Host github.com
  IdentityFile ~/.ssh/github_deploy
  IdentitiesOnly yes
EOF
ssh -T git@github.com   # type yes; it should greet you with the repository name
```

### Get the code

```bash
cd ~
git clone git@github.com:<your-account>/gooditems.git
cd gooditems
```

## 5. Settings (`.env`)

```bash
cp .env.production.example .env
nano .env
```

Fill in at least:

- **`APP_DOMAIN`**: your domain or the sslip.io one, without `https://`.
- **`DB_PASSWORD`** and **`DB_ROOT_PASSWORD`**: long random values. Make them with `openssl rand -base64 24 | tr -d '/+='`. Set them before the first start: the database is created with them.
- **`TURNSTILE_SITE_KEY`** and **`TURNSTILE_SECRET_KEY`**: a Turnstile widget for this domain in the Cloudflare dashboard.
- **`PAYMONGO_SECRET_KEY`**: your `sk_test_…` key for the demo. The webhook secret comes in section 8.
- **`DEMO_MODE=true`** for a demo: every page then opens with a notice that payments run in the PayMongo sandbox and that visitors shouldn't enter real card or GCash details. Change the wording with `DEMO_BANNER_TEXT` (one line, in quotes). Set it back to `false` before real shoppers use the site, then run `bash scripts/reload-env.sh`.
- **`AUTO_VERIFY_EMAIL=true`** for a demo: new accounts count as verified at sign-up, so visitors can check out and open a store without a confirmation mail (none is sent). Real shoppers need the mail, so set it back to `false` before launch, then run `bash scripts/reload-env.sh`. Accounts created while it is on stay verified.
- **`CREDIT_NAME` and `CREDIT_URL`**: the "Designed and built by …" line at the foot of every storefront page, linked to the URL. Leave `CREDIT_NAME` empty to hide it.

Save with **Ctrl+O, Enter**, quit with **Ctrl+X**.

Then the app key. Build the images first (a few minutes), then let Laravel make a key and paste it into `.env` as `APP_KEY=base64:…`:

```bash
docker compose -f compose.prod.yaml build
docker compose -f compose.prod.yaml run --rm --no-deps app php artisan key:generate --show
nano .env
```

Keep a copy of the whole `.env` somewhere safe (a password manager). Losing `APP_KEY` makes encrypted data (payout account numbers, refund accounts) unreadable.

## 6. First deploy

```bash
bash scripts/deploy.sh
```

It pulls the code, builds the images, starts every container, runs the migrations and caches the config. The first run takes several minutes. At the end it prints the address:

```
Deployed: https://gooditems.13-250-10-20.sslip.io
```

Open it. The first visit may take a few seconds while Caddy gets the certificate.

### Demo data (optional, never on a real launch)

The sample stores, products and accounts come from the seeders, which need Faker, a development package. For a demo only:

1. Set `INSTALL_DEV_PACKAGES=true` in `.env` and run `bash scripts/deploy.sh` again.
2. Then:
   ```bash
   docker compose -f compose.prod.yaml exec app php artisan db:seed --force
   ```

Every seeded account has the password `password`, which anyone can guess. **Don't seed a site real people use.** To start clean later: `docker compose -f compose.prod.yaml exec app php artisan migrate:fresh --force` (this deletes everything).

### The first admin

Sign up on the site with your own email, then make that account an admin:

```bash
docker compose -f compose.prod.yaml exec app php artisan tinker --execute="App\Models\User::where('email', 'you@example.com')->update(['role' => 'admin', 'email_verified_at' => now()]);"
```

With `MAIL_MAILER=log`, emails (like the sign-up confirmation) aren't sent; they're written to the log. The command above confirms the email for you. Further admins and moderators can be made from **Admin › Accounts**.

## 7. Everyday tasks

### Deploying an update

With GitHub Actions set up ([`CI-CD.md`](CI-CD.md)), a push to `main` deploys itself once CI passes. By hand, on the server:

```bash
cd ~/gooditems
bash scripts/deploy.sh             # the latest main
bash scripts/deploy.sh 1a2b3c4     # an older commit on main, to roll back
```

The site shows a maintenance page while the new version starts (usually under a minute). The script prints a secret link that lets you look around meanwhile.

> The deploy resets the server's code to the commit (`git checkout --force`): edits made to files on the server are thrown away (it lists them first). Only `.env` is kept, since git ignores it. Change code on your computer and push.

A deploy also applies any `.env` changes: it recreates the app, queue and scheduler containers so they read the current `.env`, clears and rebuilds the cached config, and restarts the queue worker.

### After changing `.env`

The PHP containers cache their settings, so editing `.env` changes nothing until they reload it. For a `.env`-only change (no new code), this is quicker than a full deploy:

```bash
cd ~/gooditems
nano .env                      # make the change, save
bash scripts/reload-env.sh
```

It puts up the maintenance page, recreates `app`, `queue` and `scheduler` from the current `.env`, runs `php artisan optimize:clear --except=cache` and `php artisan optimize`, restarts the queue worker and brings the site back. It takes about 30 seconds; visitors see the maintenance page, except for about a second while PHP restarts, when a request can fail.

Why recreate rather than restart: `.env` is mounted into the containers as a single file, and many editors save a new copy of it, so a running container can keep reading the old one. A recreated container always reads the current file. The cache store itself is left alone (`--except=cache`) because it holds maintenance mode, rate limits and the sitemap.

Run `bash scripts/deploy.sh` instead when you changed:
- `APP_NAME` or any `VITE_` key: they are baked into the front end, which only a deploy rebuilds;
- `APP_DOMAIN`: Caddy reads it for the HTTPS certificate;
- `INSTALL_DEV_PACKAGES`: it changes the image.

If the site doesn't come back, a value in `.env` is probably wrong (a database password, say): check `logs app`, fix `.env` and run the script again.

### Is everything running?

```bash
docker compose -f compose.prod.yaml ps
```

Every service should say `running (healthy)`.

### Logs

```bash
docker compose -f compose.prod.yaml logs -f app        # PHP and Laravel errors
docker compose -f compose.prod.yaml logs -f queue      # emails (with MAIL_MAILER=log), image copies, refunds
docker compose -f compose.prod.yaml logs -f caddy      # certificate and requests
docker compose -f compose.prod.yaml logs --since 1h    # everything from the last hour
```

Press **Ctrl+C** to stop following. Laravel also keeps daily files for 14 days in the `logs` volume:

```bash
docker compose -f compose.prod.yaml exec app ls storage/logs
docker compose -f compose.prod.yaml exec app tail -n 100 storage/logs/laravel-$(date +%F).log
```

Docker keeps at most 30 MB of output per container (3 files of 10 MB), so the disk doesn't fill up.

### Running an artisan command

```bash
docker compose -f compose.prod.yaml exec app php artisan <command>
```

For example `queue:failed` to see jobs that failed three times, or `queue:retry all` to try them again.

### Restarting

```bash
docker compose -f compose.prod.yaml restart            # everything
docker compose -f compose.prod.yaml restart queue      # one service
```

`restart` keeps the old settings. After changing `.env`, use `bash scripts/reload-env.sh` (see "After changing `.env`").

## 8. PayMongo test webhook

PayMongo tells the app about payments through a webhook. Online orders only become "paid" when it arrives (the order page also asks PayMongo once when the shopper comes back).

1. In the PayMongo dashboard (test mode): **Developers › Webhooks › Create**.
2. **URL:** `https://<APP_DOMAIN>/webhooks/paymongo`, for example `https://gooditems.13-250-10-20.sslip.io/webhooks/paymongo`.
3. **Events:** `checkout_session.payment.paid` and `payment.refund.updated`.
4. Copy the webhook's secret key (`whsk_…`) into `.env` as `PAYMONGO_WEBHOOK_SECRET`, then run `bash scripts/reload-env.sh`.
5. Place a test order with "Pay now" and pay on PayMongo's test page. The order should turn paid within a few seconds, and `logs queue` shows the order emails.

This is also the moment to confirm the webhook signature format with a real PayMongo webhook (see `DEPLOYMENT.md`, PayMongo go-live). If the order doesn't turn paid, check `logs app` for "signature".

### Changing the online payment methods

`PAYMONGO_METHODS` in `.env` lists the methods checkout offers, comma-separated. The shopper sees them in that order, with card always last ("Pay now: GCash, Maya, GrabPay or card").

| Value | Shoppers see |
|---|---|
| `gcash` | GCash |
| `paymaya` | Maya |
| `grab_pay` | GrabPay |
| `qrph` | QR Ph |
| `dob`, `dob_ubp` | Online banking |
| `billease` | BillEase |
| `card` | Card |

1. In the PayMongo dashboard, check that every method you want is **activated** on the account (in test mode too). If one isn't, PayMongo refuses the whole checkout and shoppers see "Online payment isn't available right now".
2. Edit `.env`, for example `PAYMONGO_METHODS=gcash,paymaya,grab_pay,qrph,card`.
3. Run `bash scripts/reload-env.sh` (the settings are cached, so they need reloading).
4. Open checkout and check the "Pay now" line lists the new methods.

Unknown values are left out and logged once a day (`logs app`, "PAYMONGO_METHODS"). If none are valid, the default `gcash,paymaya,card` is used.

## 9. Backups

### The database, every night

`scripts/backup-db.sh` saves a compressed copy of the database to `/home/ubuntu/backups` and keeps the last 7 days. Try it once:

```bash
bash ~/gooditems/scripts/backup-db.sh
ls -lh ~/backups
```

Then run it every night at 3:15 (server time, UTC) with cron:

```bash
crontab -e
```

Choose `nano` if asked, add this line at the end, save and quit:

```
15 3 * * * /usr/bin/bash /home/ubuntu/gooditems/scripts/backup-db.sh >> /home/ubuntu/backups/backup.log 2>&1
```

Copies on the same server don't help if the server is lost. To also copy each backup off the server:

1. Install rclone: `sudo apt install -y rclone`.
2. Run `rclone config` and add a remote for your R2 or S3 bucket (for R2: type *s3*, provider *Cloudflare*, with an API token for the backup bucket).
3. Set `BACKUP_RCLONE_REMOTE` in `.env`, for example `r2:gooditems-backups/db`.

### Uploads

With `MEDIA_DISK=public`, uploads live in the `uploads` volume on this server. Back them up with:

```bash
docker run --rm -v gooditems-prod_uploads:/data -v ~/backups:/backup alpine \
  tar czf /backup/uploads-$(date +%F).tar.gz -C /data .
```

For anything beyond a demo, move uploads to R2 (`MEDIA_DISK=r2`, `DEPLOYMENT.md` section 2) so they don't depend on this server.

An **EBS snapshot** of the server's disk (EC2 › Volumes › Actions › Create snapshot, or a *Data Lifecycle Manager* policy for daily ones) covers everything at once.

### Restoring the database

This replaces the current database with the backup. Pick the file, then:

```bash
cd ~/gooditems
docker compose -f compose.prod.yaml exec app php artisan down
gunzip -c ~/backups/gooditems-20270101-031500.sql.gz \
  | docker compose -f compose.prod.yaml exec -T mysql sh -c 'exec mysql -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'
docker compose -f compose.prod.yaml exec app php artisan migrate --force
docker compose -f compose.prod.yaml exec app php artisan up
```

Practise it once on a copy, not for the first time on the day you need it.

## 10. When something goes wrong

| Problem | What to check |
|---|---|
| The address doesn't load at all | The security group allows 80 and 443; the domain points to the Elastic IP (`nslookup <domain>`); `logs caddy` for certificate errors. Let's Encrypt limits retries, so fix the cause before restarting many times. |
| "502 Bad Gateway" | A container isn't healthy: `ps`, then the logs of the one that isn't. |
| The build stops with "Killed" | Out of memory: check the swap file is on (`free -h`), or use a bigger instance. |
| Links or forms go to `http://` | `APP_URL` must start with `https://`; run the deploy again after fixing `.env`. |
| Emails don't arrive | With `MAIL_MAILER=log` they're only in `logs queue`. For real sending, fill in the SMTP block in `.env`. |
| Pages work but the HTML has no content in "View source" | The `ssr` container isn't running: `logs ssr`. |
| The disk is filling up | `docker system df`; `docker image prune -a` removes old images (the deploy removes unused ones already). |
| Stuck in maintenance mode | `docker compose -f compose.prod.yaml exec app php artisan up` |

## 11. Before real shoppers use it

This server runs everything in one place, with a database you back up yourself. Before taking real orders, go through the launch checklist in [`DEPLOYMENT.md`](DEPLOYMENT.md) (section 11): real email sending, production Turnstile keys, PayMongo live keys, Sentry, backups that leave the server, and the legal items in the roadmap.
