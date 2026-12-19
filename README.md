# Gooditems

**A multi-vendor marketplace for independent Filipino stores.** Shoppers browse every store, fill one basket from several stalls and pay once. Each store ships its own items. Gooditems earns a commission on each sale.

**Live demo:** https://gooditems.13-210-156-87.sslip.io

> This is a personal project, designed and built solo from start to finish. The demo uses fictional stores and products, and online payments run in **PayMongo test mode**, so no real money moves.

---

## Why it exists

Marketplaces such as Shopee and Lazada compete on catalogue size and the lowest price. Gooditems takes a different route:

- **Curated independents.** Every store is approved by staff before its products go public.
- **Fairer for sellers.** A lower commission, simple tools, no paid ranking, and a real store page for each seller.
- **Built for Philippine shoppers.** Cash on Delivery is a first-class option, GCash, Maya and cards are supported, addresses use the PH format, prices show in pesos, and pages are server-rendered to stay fast on mid-range phones over mobile data.

## What it does

**Shoppers**
- Browse by category, search, filter by price and stock, and sort by newest, price or popularity.
- Put items from several stores in one basket and check out once. Prices and stock are re-checked on the server.
- Pay by Cash on Delivery or online (GCash, Maya, card) through PayMongo.
- Track each parcel, review products after delivery, and report a problem for a refund or replacement within 7 days.

**Sellers (store owners)**
- Apply to open a store, then manage the store profile, products, photos and stock.
- Fulfil orders step by step (pending, processing, shipped with courier and tracking, delivered), or cancel before shipping.
- See earnings, request payouts to a bank account or GCash, and reply to reviews and problem reports.

**Staff**
- Moderators review store applications, unpublish products, hide reviews, decide escalated problems and view orders read-only.
- Admins also manage categories, commission, payouts, settlements, settings, users and roles.
- Every staff decision is written to a moderation log.

## Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.4, MySQL 8.4 |
| Frontend | Inertia.js v3, Vue 3 (`<script setup>`), TypeScript, server-side rendering |
| Styling | Tailwind CSS v3 with design tokens, `lucide-vue-next` icons |
| Payments | PayMongo Checkout (GCash, Maya, cards) through Laravel's HTTP client, plus Cash on Delivery |
| Storage | Cloudflare R2 (S3-compatible) with queued WebP image variants |
| Infrastructure | Docker, Nginx or Caddy, queue worker, scheduler, SSR process |
| Testing | Pest 4 (SQLite in memory), `vue-tsc`, ESLint, Pint |
| CI/CD | GitHub Actions, deployed to AWS EC2 |
| Monitoring | Sentry (when a DSN is set) |

## Engineering highlights

- **Money is exact.** All amounts are integer centavos, never floats, and are shown through one `Price` component.
- **One checkout, many parcels.** A checkout creates one `Order`, split into one `SubOrder` per store, with `OrderItem` snapshots of name, price and quantity. Commission is recorded on each sub-order when it is placed.
- **Safe writes.** Checkout, stock changes, refunds and payouts run inside database transactions with row locks. `PlaceOrder` re-checks every line, and anything changed stops the order with a reason.
- **Payments are confirmed by webhooks, not redirects.** Signature-checked webhooks process each event once. Unpaid online orders expire on a schedule and release their stock. Refunds go back through PayMongo from a queued, retried job.
- **Authorization lives in Gates and Policies.** Roles and store ownership are never checked inline. Abilities are passed to Vue as `can` booleans.
- **The server is the source of truth.** Prices, totals, stock and ownership are never trusted from the client.
- **Fast pages.** Server-rendered HTML, resized WebP images with `srcset`, and deferred loading for heavy sections such as reviews.
- **Hardened for production.** Named rate limits, security headers with a nonce-based CSP, queued emails, a health check that tests the database, and encrypted payout account numbers.
- **SEO.** A generated sitemap, `robots.txt`, canonical URLs, Open Graph tags and JSON-LD for products, offers, ratings and breadcrumbs.
- **Tested by role.** Feature tests cover the happy path, validation and authorization for each role and context: guest, user, vendor (own and other stores), moderator and admin.

## Design

The interface follows a documented design system called **The Sunday Market**: kraft-board ground, tarpaulin-blue bands, white price-tag boards with square corners, condensed uppercase signs, and market-sun yellow for the one action to press. Storefront pages use a brand register, and the seller and admin dashboards use a calmer, denser product register.

Accessibility targets WCAG 2.2 AA, and layouts are checked at 375px, 768px and 1280px. See [`DESIGN.md`](DESIGN.md).

## Getting started

### Requirements
- Docker with Docker Compose
- [mkcert](https://github.com/FiloSottile/mkcert) for the local TLS certificate
- Node.js and npm on the host, for type checking and linting

### Run it locally

```bash
# 1. Configure
cp .env.example .env

# 2. Local domain (add this line to your hosts file)
#    127.0.0.1 gooditems.test

# 3. Local TLS certificate
mkcert -cert-file docker/nginx/certs/gooditems.test.pem \
       -key-file docker/nginx/certs/gooditems.test-key.pem \
       gooditems.test localhost 127.0.0.1

# 4. Start the stack
docker compose up -d --wait

# 5. Generate the app key if .env has none, then migrate and seed
docker compose exec -u www-data app php artisan key:generate
docker compose exec -u www-data app php artisan migrate:fresh --seed
```

Open **https://gooditems.test**. Local email is caught by Mailpit at http://localhost:8025.

| Service | Role |
|---|---|
| `nginx` | TLS and reverse proxy |
| `app` | PHP-FPM 8.4 |
| `queue` | Background jobs (emails, image variants, refunds) |
| `scheduler` | Scheduled jobs, such as expiring unpaid online orders |
| `ssr` | Builds the front end and serves Inertia SSR |
| `mysql` | MySQL 8.4 |
| `mailpit` | Catches all local mail |

Front-end changes are not hot-reloaded. After editing Vue, TypeScript or CSS, run `docker compose restart ssr`, wait until it is healthy, then reload the browser.

### Testing online payments locally

PayMongo cannot reach a local domain. After paying on PayMongo's test page, send the app the signed "paid" webhook yourself:

```bash
docker compose exec -u www-data app php artisan paymongo:simulate GI-XXXXXX-XXXX
```

This needs `PAYMONGO_WEBHOOK_SECRET` set in `.env`. Any value works locally.

## Quality checks

```bash
docker compose exec -u www-data app php artisan test       # Pest feature tests
docker compose exec -u www-data app ./vendor/bin/pint      # PHP formatting
npx vue-tsc --noEmit                                       # TypeScript
npm run lint                                               # ESLint
npm run build                                              # client and SSR bundles
```

## Project structure

```
app/
  Actions/            Single-purpose business logic (PlaceOrder, FulfilSubOrder, RequestPayout, ResolveProblem)
  Enums/              Backed enums for roles and statuses
  Http/Controllers/   Storefront, Vendor and Admin controllers
  Policies/           Authorization rules
  Services/           PayMongo client
  Support/            Money, commission, earnings, media and structured-data helpers
resources/js/
  Pages/              Storefront, Vendor and Admin pages
  Layouts/            Storefront and dashboard layouts
  Components/         Shared components (Price, Modal, DataTable and others)
routes/               web.php (storefront), vendor.php, admin.php
docs/                 Roadmap, deployment guides and CI/CD notes
```

## Deployment

The app runs on a single AWS EC2 server with Docker, behind Caddy, with GitHub Actions for CI and automatic deploys. Uploads are stored on Cloudflare R2.

- [`docs/DEPLOYMENT-EC2.md`](docs/DEPLOYMENT-EC2.md): single-server Docker deployment
- [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md): Laravel Forge alternative, production `.env`, backups and the launch checklist
- [`docs/CI-CD.md`](docs/CI-CD.md): the CI and deploy workflows

## Documentation

| File | Purpose |
|---|---|
| [`docs/ROADMAP.md`](docs/ROADMAP.md) | Platform brief, roles and access, core data model, and the chunk-by-chunk roadmap |
| [`PRODUCT.md`](PRODUCT.md) | Users, purpose, positioning and product principles |
| [`DESIGN.md`](DESIGN.md) | The Sunday Market design system: tokens, type, components and motion |
| [`CLAUDE.md`](CLAUDE.md) and [`AGENTS.md`](AGENTS.md) | Stack, commands, engineering standards and definition of done for AI coding agents |

## AI-assisted development

This project is built with AI coding agents under human direction. The standards live in `CLAUDE.md` and `AGENTS.md`: work proceeds one roadmap chunk at a time, a plan is approved before code is written, and each change ships backend, UI and tests together. Every change is reviewed, and tests, type checks, linting and formatting must pass before it counts as done.

## Status

Roadmap chunks 0 to 12 are complete: foundation and design system, vendor onboarding, products, storefront, basket, Cash on Delivery checkout, fulfilment, PayMongo payments, commissions and payouts, reviews, the admin dashboard, problems and refunds, and production readiness.

**In progress:** product variants (size and colour).

**Later, not planned yet:** wishlists, vouchers, regional shipping rules, courier API integration, customer-to-seller chat, configurable staff permissions and multi-language support.

## Notes

- Demo data is fictional and only appears in local and demo environments. Production shows real content or an empty state.
- Legal documents (Terms of Use, Seller Agreement, Privacy Policy, Returns & Refunds Policy) are drafts and need lawyer review before a real launch.

---

© 2026 Pete Eldrich Taruc. Built by [Pete Eldrich Taruc](https://www.peteeldrichtaruc.dev).