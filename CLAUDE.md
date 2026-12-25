# Gooditems — Multi-Vendor E-commerce Platform

Platform brief, roles and feature roadmap: @docs/ROADMAP.md
Product context: `PRODUCT.md` · Design system: `DESIGN.md` (read both before any UI work; the impeccable skill loads them too).

## Stack
- Laravel 13, PHP 8.4 (Docker), MySQL 8.4; Pest 4 for tests (SQLite in-memory)
- Inertia.js **v3** + Vue 3 (`<script setup lang="ts">`) + TypeScript. Write v3 APIs, not v2: no bundled axios (use Inertia's router/`useForm`/`useHttp`), v3 event names.
- Inertia SSR: entry `resources/js/ssr.ts`, served by the `ssr` container (no `@inertiajs/vite` plugin; SSR is not automatic in Vite dev).
- Breeze auth scaffolding (Vue + TS + SSR), reshaped to the Gooditems design.
- Tailwind CSS **v3** via PostCSS and `tailwind.config.js` (design tokens live there). Use v3 syntax only; don't write v4 `@theme`/`@import "tailwindcss"` CSS.
- Icons: `lucide-vue-next`.

## Running locally (Docker, https://gooditems.test)
- Up: `docker compose up -d --wait` · Down: `docker compose down`
- Services: `nginx` (TLS, mkcert cert in `docker/nginx/certs`), `app` (php-fpm 8.4), `queue`, `scheduler` (`schedule:work`: expires unpaid online orders every minute), `ssr` (installs packages, runs `npm run build`, then serves SSR), `mysql` 8.4, `mailpit` (catches all local mail; inbox at http://localhost:8025).
- All config lives in `.env` (copy `.env.example` on a fresh clone). After changing it, run `docker compose restart app queue` (and `restart ssr` if a `VITE_` variable changed).
- **Front-end changes are not hot-reloaded.** After editing Vue/TS/CSS, rebuild with `docker compose restart ssr` and wait for it to be healthy (`docker compose ps`), then reload the browser. PHP changes apply on reload.
- Needs `127.0.0.1 gooditems.test` in the Windows hosts file. Regenerate cert: `mkcert -cert-file docker/nginx/certs/gooditems.test.pem -key-file docker/nginx/certs/gooditems.test-key.pem gooditems.test localhost 127.0.0.1`

## Commands
- Run every command in `app` as `www-data` (`-u www-data`), the user php-fpm runs as. As root, artisan creates files and folders in `storage/` (logs, uploads, seeded photos) that the web server can't write to.
- Artisan / Composer: `docker compose exec -u www-data app php artisan ...`, `docker compose exec -u www-data app composer ...`
- Tests: `docker compose exec -u www-data app php artisan test` (filter: `--filter=StorefrontHome`)
- PHP format: `docker compose exec -u www-data app ./vendor/bin/pint`
- Fresh DB + seed: `docker compose exec -u www-data app php artisan migrate:fresh --seed`
- Fix ownership left by an earlier root command: `docker compose exec app chown -R www-data:www-data storage bootstrap/cache`
- Uploads go to the `media` disk (`MEDIA_DISK`: `public` locally, `r2` in production) through `App\Support\Media`; never hard-code a disk. Resized WebP copies are made by the queue worker. For images that have none (or after changing the sizes): `docker compose exec -u www-data app php artisan images:variants` (`--force` remakes them).
- Online payments locally: PayMongo can't reach `gooditems.test`, so after paying on PayMongo's test page run `docker compose exec -u www-data app php artisan paymongo:simulate GI-XXXXXX-XXXX` to send the app the signed "paid" webhook (needs `PAYMONGO_WEBHOOK_SECRET` set; any value works locally).
- Type check: `npx vue-tsc --noEmit` · Lint: `npm run lint` (run on the host)
- Production build check: `npm run build` (client + SSR bundles)

## Production
- Deployment, the production `.env`, backups and the go-live checklists: `docs/DEPLOYMENT.md` (Forge). One EC2 server with Docker instead: `docs/DEPLOYMENT-EC2.md`, using `compose.prod.yaml`, `docker/php/Dockerfile.prod`, `docker/prod/`, `docker/caddy/`, `.env.production.example` and `scripts/deploy.sh` / `scripts/reload-env.sh` (`.env`-only changes) / `scripts/backup-db.sh`. Update both when a feature adds a process, a service or an env key. CI and automatic deploys: `.github/workflows/` (`ci.yml`, `deploy.yml`), explained in `docs/CI-CD.md`; keep CI's PHP extensions in step with `Dockerfile.prod`.

## Codebase map
- Routes by area: `routes/web.php` (storefront), `routes/vendor.php` (`/vendor`), `routes/admin.php` (`/admin`). Create the vendor/admin files when those areas arrive.
- Controllers: `app/Http/Controllers/{Storefront,Vendor,Admin}`. Shared Inertia props: `app/Http/Middleware/HandleInertiaRequests.php`.
- Vue: pages in `resources/js/Pages/{Storefront,Vendor,Admin}`, layouts in `resources/js/Layouts`, shared components in `resources/js/Components`, directives in `resources/js/directives` (`v-reveal`), shared types in `resources/js/types` (must match what controllers return).

## Design is part of every feature
Design is built with the feature, never added later. A feature is not done until its UI is finished.
- Use the **impeccable** skill for all UI work. `PRODUCT.md` (who/why) and `DESIGN.md` (clean storefront: tokens, type, components, motion, don'ts; redesign chunks in `docs/REDESIGN.md`) are the source of truth. Follow them; update `DESIGN.md` when a new pattern is introduced.
- New screen or flow: plan it with `/impeccable shape`, then build. Before calling it done, run `/impeccable audit` and `/impeccable polish` on what changed.
- Storefront pages follow the **brand** register. Vendor and admin dashboards follow the **product** register: same type and colours, but calmer surfaces, denser layouts and feedback-only motion.
- Reuse components in `resources/js/Components` before creating new ones. If a pattern repeats, extract it and record it in `DESIGN.md`.
- Use design tokens from `tailwind.config.js` only. No arbitrary colours, spacing or font sizes in templates.
- Every screen handles its loading, empty, error and success states, plus validation messages on forms.
- Mobile-first and responsive. Check it at 375px, 768px and 1280px.
- Accessibility: WCAG 2.2 AA. Semantic HTML, labelled inputs, visible focus, keyboard navigation, sufficient contrast, meaningful `alt` text. Respect `prefers-reduced-motion`.
- Commerce copy is precise: prices, stock, shipping and fees are always clear, with no surprises at checkout. Prices use the `Price` component.
- Performance: lazy-load below-the-fold images, set image dimensions, no layout shift on SSR pages.

## Engineering standards — keep it simple
- Build what the current feature needs. No speculative abstractions, interfaces with one implementation, repositories over Eloquent, or packages that save a few lines.
- Follow Laravel conventions first: resource controllers, Form Requests for validation, Policies for authorization, Eloquent relationships and scopes.
- Keep controllers thin. Use a single-purpose `app/Actions/*` class only when logic is reused or non-trivial (checkout, order splitting, payouts).
- Pass data to Inertia through API Resources or explicit arrays, never raw models.
- Money is integer centavos, never floats. Statuses and roles are backed enums in `app/Enums`.
- Wrap multi-step writes (checkout, stock changes, payouts) in DB transactions. Eager-load to avoid N+1; `Model::preventLazyLoading()` outside production.
- Authorization goes through Gates and Policies only (`can`, `authorize`, `can` middleware). Never check `role` or store ownership inline in controllers or Vue. Pass abilities to pages as `can` booleans.
- Vendor is store ownership, not a role (see ROADMAP). Vendors can never buy or review their own products.
- SSR-safe code only: no `window` or `document` outside `onMounted` or client-only directives.
- Never trust the client with prices, totals, stock or ownership. Recompute and authorize on the server.

## Definition of done (every feature)
1. Backend, UI and tests ship together in one change.
2. Pest feature tests cover the happy path, validation and authorization for every role and context that touches the feature (guest, user, vendor own/other store, moderator, admin).
3. Tests, `npx vue-tsc --noEmit`, `npm run lint` and Pint all pass.
4. `/impeccable audit` raises no unresolved issues on the changed screens.
5. All states (loading, empty, error) and mobile layouts are done, checked after `docker compose restart ssr`.
6. Seeders updated so the feature can be seen with realistic local data; chunk ticked in `docs/ROADMAP.md`.

## Workflow
- Work through `docs/ROADMAP.md` one chunk at a time. For anything bigger than a small fix, propose a plan (data, routes, screens, tests, questions) and wait for approval.
- Build in small steps and stop for review after each one.
- Don't edit migrations that have already run on shared environments; add new ones.
- Never commit `.env`, secrets or local config (`.impeccable/config.local.json`, `.claude/settings.local.json`).
