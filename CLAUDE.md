# Gooditems — Multi-Vendor E-commerce Platform

## Stack
- Laravel 13 (PHP 8.3+)
- Inertia.js + Vue 3 (`<script setup lang="ts">`) + TypeScript
- Inertia SSR enabled (`resources/js/ssr.ts`)
- Breeze auth scaffolding (Vue + TS + SSR stack), Tailwind CSS
- Pest for tests, MySQL

## Commands
- Dev (server, queue, logs, Vite): `composer run dev`
- Build client + SSR bundles: `npm run build`
- SSR server (after build): `php artisan inertia:start-ssr`
- Tests: `php artisan test`
- Type check: `npx vue-tsc --noEmit`
- Lint: `npm run lint`
- PHP format: `./vendor/bin/pint`
- Fresh DB + seed: `php artisan migrate:fresh --seed`

### Docker (https://gooditems.test)
- Services: `nginx` (TLS, mkcert cert in `docker/nginx/certs`), `app` (php-fpm 8.4), `queue`, `ssr` (builds assets + runs Inertia SSR), `mysql` 8.4. All have healthchecks except `queue`.
- Up: `docker compose up -d --wait` · Down: `docker compose down`
- Artisan/Composer: `docker compose exec app php artisan ...`, `docker compose exec app composer ...`
- Rebuild front-end + SSR after JS changes: `docker compose restart ssr`
- Container env (DB, APP_URL, SSR URL) is set in `compose.yaml` and overrides `.env`.
- Needs `127.0.0.1 gooditems.test` in the Windows hosts file. Regenerate cert: `mkcert -cert-file docker/nginx/certs/gooditems.test.pem -key-file docker/nginx/certs/gooditems.test-key.pem gooditems.test localhost 127.0.0.1`

## Domain
Roles: **admin** (runs the platform), **vendor** (owns a store, lists products, fulfils orders), **customer** (browses, buys).
- A user can be a customer and also own a vendor store.
- One checkout can hold items from several vendors. An `Order` is split into per-vendor `SubOrder`s; each vendor fulfils and is paid only for theirs.
- The platform takes a commission per sub-order; vendor payouts are tracked separately from customer payments.
- Vendors are approved by an admin before their products go public.

## Design is part of every feature
Design is built with the feature, never added later. A feature is not done until its UI is finished.
- Use the **impeccable** skill for all UI work. `PRODUCT.md` (who/why) and `DESIGN.md` (tokens, type, components) in the project root are the source of truth: read them before any UI change and follow them.
- New screen or flow: plan it with `/impeccable shape`, then build. Before calling it done, run `/impeccable audit` and `/impeccable polish` on what changed.
- Storefront pages (home, category, product, store, cart, checkout) follow the **brand** register: they sell. Vendor and admin dashboards follow the **product** register: clear, dense and fast, no decoration.
- Reuse components in `resources/js/Components` before creating new ones. If a new pattern repeats, extract it and record it in `DESIGN.md`.
- Use design tokens (Tailwind theme values) only. No arbitrary colours, spacing or font sizes in templates.
- Every screen handles its loading, empty, error and success states, plus validation messages on forms.
- Mobile-first and responsive. Check it at 375px, 768px and 1280px.
- Accessibility: WCAG 2.2 AA. Use semantic HTML, labelled inputs, visible focus, keyboard navigation and sufficient contrast. Product images need meaningful `alt` text.
- Commerce copy is precise: prices, stock, shipping and fees are always clear, and there are no surprises at checkout.
- Performance: lazy-load below-the-fold images, set image dimensions, and keep SSR pages free of layout shift.

## Engineering standards — keep it simple
- Build what the current feature needs. No speculative abstractions, interfaces with one implementation, repositories over Eloquent, or packages that save a few lines.
- Follow Laravel conventions first. Use resource controllers, Form Requests for validation, Policies for authorization, and Eloquent relationships and scopes.
- Keep controllers thin. Move logic into a single-purpose `app/Actions/*` class only when it is reused or non-trivial (checkout, order splitting, payouts).
- Pass data to Inertia through API Resources or explicit arrays, never raw models.
- Store money as integer cents, never floats. Use backed enums in `app/Enums` for statuses.
- Wrap multi-step writes (checkout, stock changes, payouts) in DB transactions. Watch for N+1 queries: eager-load, and enable `Model::preventLazyLoading()` outside production.
- Routes by area: `routes/web.php` (storefront), `routes/vendor.php` (`/vendor`), `routes/admin.php` (`/admin`).
- Vue pages go in `resources/js/Pages/{Storefront,Vendor,Admin}/...`. Shared TS types go in `resources/js/types` and must match the Resources.
- SSR-safe code only: no `window` or `document` outside `onMounted`.
- Never trust the client with prices, totals, stock or vendor ownership. Always recompute and authorize on the server.

## Definition of done (every feature)
1. Backend, UI and tests are shipped together in one change.
2. Pest feature tests cover the happy path, validation and authorization.
3. `php artisan test`, `npx vue-tsc --noEmit`, `npm run lint` and `./vendor/bin/pint` all pass.
4. `/impeccable audit` raises no unresolved issues on the changed screens.
5. All states (loading, empty, error) and mobile layouts are done.

## Workflow
- For anything bigger than a small fix, propose a short plan (data, routes, screens, tests) and wait for approval.
- Work in small vertical slices: one feature end-to-end before starting the next.
- Don't edit migrations that have already run on shared environments; add new ones.
- Never commit `.env` or secrets.
