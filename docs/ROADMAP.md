# Gooditems — Platform Brief & Roadmap

## The platform
Gooditems is a multi-vendor marketplace for the Philippines. Independent sellers open a store, list products and fulfil their own orders. Shoppers browse every store, add items from several stores to one cart and pay once. Gooditems earns a commission on each sale.

- **Currency:** PHP (₱), stored as integer centavos. Display it as `₱1,299.00`.
- **Payments:** Cash on Delivery first, then PayMongo (GCash, Maya, cards).
- **Shipping:** each vendor ships their own items. Start with a flat shipping fee per store per order. Vendors enter the courier and tracking number by hand.
- **Language and time zone:** English UI, `Asia/Manila`.

## Roles and access

### Roles (`users.role` enum)
| Role | Who | Access |
|---|---|---|
| `user` | Everyone who registers (default) | Storefront and their account. Can apply to open a store. |
| `moderator` | Platform staff | `/admin` moderation: review store applications, suspend stores, unpublish products, hide reviews, view orders (read-only). No money, settings or staff management. |
| `admin` | Platform owners | Everything a moderator can do, plus categories, payouts, commission and settings, suspending users and changing roles. |

### Contexts (what a person is doing, not a role)
- **Customer:** any signed-in user who shops, orders and reviews. Every role can shop.
- **Vendor:** any user who owns a store with status `approved`. This unlocks the vendor dashboard (`/vendor`). Ownership is checked through `user → store`, never through `role`. If the store is rejected or suspended, vendor access goes away, but the user can still shop normally.

A moderator or admin who owns a store acts as a vendor only inside their own store.

### Rules
- Vendors cannot buy from their own store: own products can't be added to the cart or checked out, and they can't be reviewed by their owner.
- All authorization goes through Gates and Policies (`can`, `authorize`, `can` route middleware). Never check `role` or store ownership inline in controllers or Vue. Pass abilities to pages as `can` booleans through Inertia.
- No permissions package for now. Revisit (spatie/laravel-permission) only if we need configurable staff permissions or team members inside a vendor's store.

## Core model (grow it chunk by chunk, don't create it all up front)
- `User` has one `Store`. A `Store` has many `Product`s. A `Product` has many `ProductImage`s and belongs to a `Category`.
- `Cart` has many `CartItem`s.
- `Order` (one per checkout, the customer's view) has many `SubOrder`s (one per store, the vendor's view). A `SubOrder` has many `OrderItem`s (a snapshot of name, price and quantity at purchase).
- `Payment` belongs to `Order`. `Payout` belongs to `Store`. `Review` belongs to `Product`, `User` and the `OrderItem` it was written for.
- `ModerationLog` records staff actions (who, what, target, reason, when).

---

## How we work through the roadmap
- One chunk at a time, in order. Each chunk is a vertical slice: migrations, models, factories, seeders, routes, controllers, Vue pages, design and tests together.
- At the start of a chunk: read this file and `PRODUCT.md`/`DESIGN.md`, then propose a plan (data changes, routes, screens, tests, open questions) and wait for approval before writing code.
- Large chunks may be split into smaller steps. Stop for review after each step.
- Tests for every chunk cover each role and context that touches it: guest, user, vendor (own store versus another store), moderator, admin.
- At the end of a chunk: meet the Definition of Done in `../CLAUDE.md`, update the seeders so the feature can be seen in the browser with realistic demo data, tick the chunk below, and suggest a commit message.
- Anything marked "Later" stays out unless the roadmap is changed.

---

## Chunks

### [x] 0. Foundation & design system
Goal: the app looks and feels like Gooditems, and roles work, before any commerce feature exists.
- Design tokens in Tailwind (colours, type scale, spacing, radii, shadows), built from `DESIGN.md`.
- Three layouts: **Storefront** (header with search, category nav, cart icon, account menu; footer), **Vendor** dashboard (sidebar), **Admin** dashboard (sidebar).
- Core components: Button, Input/Select/Textarea with errors, Card, Badge, Modal, Dropdown, Table, Pagination, EmptyState, Toast/flash messages, Price, Image with fallback.
- Restyle every Breeze page (login, register, forgot/reset password, verify email, profile) to match.
- `role` enum on users (`user`, `moderator`, `admin`; default `user`). Gates for staff abilities. `/admin` is open to moderators and admins, and its navigation shows only what each role can do. Share the current user's abilities with every page through Inertia.
- The account menu links to "Admin" for staff and "Seller dashboard" for vendors (vendors arrive in chunk 1).
- Placeholder home page in the storefront layout.
- Seed an admin, a moderator and a few users.

### [x] 1. Vendor onboarding & stores
- "Sell on Gooditems": a signed-in user applies by creating a store (name, slug, description, logo, banner, contact email or phone, pickup address). One store per user.
- Store status: `pending`, `approved`, `rejected`, `suspended` (enum). Moderators and admins approve or reject applications (with a reason for rejection), and the owner is emailed the result. Each decision is written to `ModerationLog`.
- The vendor side of the shared `DashboardLayout` (vendor navigation) and the "Seller dashboard" link in the account menu, moved here from chunk 0 because there was nothing to link to yet.
- `/vendor` is open only to owners of approved stores. Owners of pending or rejected stores see their application status instead.
- Vendor dashboard home: a setup checklist once approved.
- Vendors edit their store profile. Public store page at `/stores/{slug}` (approved stores only).
- Seed several approved stores, plus one pending and one rejected.

### [x] 2. Categories & vendor product management
- Admins manage categories (name, slug, optional parent, one level deep, image).
- Vendors create, edit and delete their own products: name, slug, description, category, price, optional compare-at price, stock quantity, SKU, multiple images (reorderable, one primary), status `draft`/`published`.
- Vendor product list with search, status filter and stock indicator.
- Moderators and admins can unpublish any product with a reason (logged, and the vendor is notified).
- Only `published` products from approved stores are public.
- Later: variants (size, colour).

### [x] 3. Storefront browsing
- Home: featured categories, new arrivals, featured stores.
- Real data on the home page (featured categories, new arrivals, featured stores, the example basket); the demo-data class is gone and demo content lives in the seeders.
- Category page and all-products page: filters (category, price range, in stock), sort (newest, price), pagination. "Popular" sort waits for orders (after chunk 5).
- Product page: image gallery, price, stock state, store card, quantity selector, related products. On their own products, vendors see "This is your product" with an edit link. The add-to-cart button arrives with the cart in chunk 4 (until then: "Ordering opens soon").
- Search across product names and descriptions (plain database search, every word must match).
- SEO basics: titles, meta descriptions, Open Graph tags on product, category and store pages (works with SSR).

### [x] 4. Cart
- Works for guests (session) and signed-in users (database). The guest cart merges into the user's cart on login.
- Add, update quantity, remove. Prices and stock are always re-checked on the server.
- Vendors can't add their own products. If a guest cart holding a vendor's own products merges on login, those items are removed with a clear message.
- Cart page groups items by store, with a subtotal and shipping fee per store and a grand total.
- Header cart count; "added to cart" feedback. The add-to-cart button replaces "Ordering opens soon" on the product page.
- Stores without a shipping fee: publishing requires the fee, and the basket refuses products from a store that has none (decided in chunk 4).
- Built as the "basket" (`/basket`, `Cart`/`CartItem` in code). Lines that can't be bought now (sold out, unpublished, store closed) stay marked and out of the totals; quantities above stock are lowered with a notice. `App\Actions\Basket\SummarizeBasket` prices it on the server, for checkout to reuse.

### [x] 5. Checkout & orders (Cash on Delivery)
- Saved customer addresses (PH format: region, province, city/municipality, barangay, street, postal code, phone).
- Checkout: address, then review grouped by store, then place order. One `Order` is split into one `SubOrder` per store, with `OrderItem` snapshots.
- Stock is decremented, and the order created, inside one DB transaction. Fail clearly if stock ran out. Re-check that no item belongs to the buyer's own store.
- Turnstile (interaction-only) on the place-order step, as on login and sign-up.
- Payment method: COD. Order confirmation page and email to the customer; new-order email to each vendor.
- Account: order history and order detail showing each sub-order's status.

- "Popular" sort on browse pages, from order counts.
- Built as: `/account/addresses` (region from the 18-region list; province, city and barangay as text), `/checkout` (one page; Cash on Delivery is paid per parcel and the page says so), `App\Actions\Checkout\PlaceOrder` (locks products, re-checks every line and a fingerprint of what was reviewed; anything changed stops the order with a reason), `/account/orders`. "Popular" counts quantities ordered in the last 90 days, cancelled parcels excluded.
- Account deletion: a shopper's orders stay with the buyer removed and the address copy kept; a seller whose store has orders can't delete their account yet.

### [x] 6. Vendor fulfilment
- Vendor sub-order list and detail (own store only).
- Status flow: `pending` → `processing` → `shipped` (courier and tracking number) → `delivered`. `cancelled` is allowed before shipping and restores stock.
- The customer is emailed at each status change, and the order page reflects it.
- Moderators and admins can view all orders and sub-orders (read-only).
- Built as: `/vendor/orders` (tabs by step, search) and an order page with the one next step; `App\Actions\Orders\FulfilSubOrder` locks the parcel, allows one step forward at a time and puts stock back on cancel. The shopper is emailed when a parcel ships, is delivered or is cancelled (not for packing, which the order page shows), and their order page has a progress strip, courier and tracking. Staff get `/admin/orders`, read-only, one row per checkout.

### [x] 7. Online payments (PayMongo)
- PayMongo Checkout for GCash, Maya and cards. Keep COD.
- Order payment status: `unpaid`, `paid`, `failed`, `refunded`. Confirmation comes from verified webhooks, never from the redirect alone.
- Unpaid online orders expire after a set time and release their stock (scheduled job).
- Use test mode keys in development.
- Built as: a "Pay now: GCash, Maya or card" choice at checkout that opens a PayMongo Checkout Session (`App\Services\PayMongo`, Laravel's HTTP client, no package). Online orders hold their stock for `PAYMONGO_PAYMENT_WINDOW` minutes (30), stay hidden from stalls and send no emails until `checkout_session.payment.paid` arrives at `POST /webhooks/paymongo` (signature-checked, each event once). `orders:expire-unpaid` runs every minute in the `scheduler` service: it closes the checkout, and either puts the stock back or, if PayMongo says it was paid, marks it paid. A stall cancelling a parcel paid online refunds that parcel through PayMongo (queued `SendRefund`, retried); a payment that arrives after expiry is refunded in full with an email. Locally, `php artisan paymongo:simulate {order}` sends the signed paid webhook.
- Coming back from PayMongo (`?payment=done`) on an order still unpaid, the order page asks PayMongo about the checkout once (`ConfirmReturnedPayment`, full visits only, not the page's follow-up checks) and records the payment through `MarkOrderPaid` if it went through, so shoppers don't depend on the webhook alone. A PayMongo error falls back to waiting for the webhook.
- Before going live: confirm the webhook signature format against one real PayMongo test webhook (their docs page was missing when this was built), register the webhook for `checkout_session.payment.paid` and `payment.refund.updated`, and set `PAYMONGO_WEBHOOK_SECRET` to the secret PayMongo shows.

### [x] 8. Commissions, earnings & payouts
- Platform commission rate (global setting, optional per-store override, admin only), recorded on each sub-order when it is created.
- Vendor earnings page: gross, commission, net, and what's available versus pending (earnings become available once a sub-order is delivered).
- Vendors request payouts to a saved bank account or GCash number. Admins mark them paid with a reference number. Moderators have no access. Keep a simple history.
- Built as: commission in basis points on the items only (shipping goes to the stall), 10% by default. `/admin/settings` holds the rate, and a store's own rate sits on its admin page; both are logged. Each sub-order records `commission_bps`, `commission_cents` and `net_cents` when it is placed (`App\Support\Commission`).
- `App\Support\StoreEarnings`: delivered online parcels are available and undelivered ones pending. Commission on delivered Cash on Delivery parcels comes off the balance, and so do payouts requested or paid. Below zero, the stall owes Gooditems; collecting that is left for later.
- What a stall owes (added before launch): admins record **settlements** (money a store sent for its Cash on Delivery commission, by GCash or bank with a reference) from the store's admin page, capped at what it owes; a mistake is voided with a reason. Both are logged and emailed, settlements raise the balance, and `/admin/payouts` has "Owed to us" and "Settlements" tabs. Gooditems' own GCash and bank details live in `/admin/settings` and show on the seller's earnings page while it owes. **Cash on Delivery limit** (`App\Support\CodLimit`, ₱2,000 by default, in settings): a store owing that much or more can't take Cash on Delivery for its items (basket and checkout say so; `PlaceOrder` refuses it), other stalls are unaffected, and it comes back on its own once paid down. A stall can also turn Cash on Delivery off in its store profile (`stores.accepts_cod`); `Store::takesCashOnDelivery()` (its choice and the limit) is the one rule used by the basket, checkout, `PlaceOrder` and the "Cash on Delivery available" / "Online payment only" labels on product and store pages. The Seller Agreement (2026-12-16.4) describes all three.
- `/vendor/earnings` (balance, list of parcels, payouts) and `/vendor/payout-account` (bank or GCash, number encrypted and masked). Payouts: at least ₱500, up to the balance, one open at a time (`App\Actions\Payouts\RequestPayout` locks the store). `/admin/payouts` is admins only: mark paid with the reference, or decline with a reason (`DecidePayout`, logged, seller emailed).

### [x] 9. Reviews & ratings
- Customers can review a product (1–5 stars plus text) only after their sub-order is delivered, once per order item. Store owners can never review their own products.
- Average rating and count on product cards and product pages. Store rating is the average of its products.
- Turnstile (always visible) on review submission.
- Vendors can reply once to each review on their products.
- Moderators and admins can hide reviews with a reason (logged).
- Built as: one `Review` per order item (`reviews.order_item_id` unique), stars required and text optional (2,000 characters), final once posted. `ReviewPolicy::create` allows it on your own delivered item, product still there, not your own store, not rated yet. "Rate it" on the shopper's order page and `/account/reviews` (waiting, written, hidden with the reason); the always-visible Turnstile on the form.
- Products keep `rating_count` and `rating_sum` from visible reviews (`Product::refreshRating()`), so boards need no extra queries. The store's rating counts every visible review across its products (decided instead of an average of averages). Shoppers see first name and last initial ("Ana R.").
- Product page: average and a 5-to-1 breakdown in the server HTML; the reviews are deferred, 10 at a time. Sellers reply once at `/vendor/reviews` (the shopper is emailed); staff hide at `/admin/reviews` with a reason (`HideReview`, logged, no email).

### [x] 10. Admin dashboard
- Metrics: sales, orders, new users, pending store applications, pending payouts (with date ranges). Moderators see moderation metrics only; admins see everything.
- Moderators and admins: stores (approve, reject, suspend), products (unpublish), reviews (hide), orders (view only), moderation log.
- Admins only: users (view, suspend, change role), categories, payouts, settings (commission rate, shipping defaults).
- Suspending a user signs them out and blocks login. Suspending a store hides its products and blocks its vendor dashboard.
- Built as: `/admin` overview with periods (7, 30, 90 days, this month, Manila time) compared with the period before (`App\Support\AdminMetrics`). A sale is the items on parcels released to stalls, cancelled ones left out, on the day the order was placed. Admins get sales, orders, average, commission, new accounts and a sales-per-day chart (no library); moderators get moderation figures only and no money leaves the server for them.
- Stores: suspend (reason, emailed) and reinstate from the admin store page, logged. A suspended seller keeps only their Orders pages (`fulfil-orders` gate) to finish what was placed; everything else in `/vendor` closes. `/admin/log` lists every decision with tabs and a staff filter; money and account entries are admins only.
- Accounts (admins only): `/admin/users` with role changes (logged; never your own, never the last active admin) and suspension, which deletes the person's sessions, rotates their remember token, suspends an approved store they own with the same reason, and emails them. Login is refused with a plain message, and `SignOutSuspendedUsers` signs out a request already in flight. Reinstating doesn't reopen the store.
- Shipping defaults in `/admin/settings`: a suggested fee that fills in an unset store fee, and a maximum (₱1,000 by default, up to ₱5,000) that store profiles must respect.

### [x] 11. Problems, returns & refunds
- Shoppers report a problem with a delivered parcel within 7 days (damaged, wrong item, missing item, not as described, not received): affected items and quantities, a note, up to 3 photos, and whether they'd like a refund or a replacement. One open report per parcel.
- The stall replies within 3 days: full refund, partial refund, replacement, ask for the item back first (return shipping free for the shopper), or decline with a reason. No reply in 3 days escalates automatically (scheduled job).
- Moderators and admins decide escalations (refund, partial refund, replacement or decline, with a reason, logged). Their decision is final in the app.
- Money: refundable = the parcel's items plus shipping, minus refunds already made; shipping only on a full refund. Online: refunded through PayMongo (several refunds per parcel allowed, sent once each). Cash on Delivery: the stall sends it by GCash or bank with a reference; the shopper confirms (automatic after 7 days) or escalates if it never came.
- Earnings: refunds come off the stall's earnings, and Gooditems returns the commission on the refunded items in proportion (COD commission owed goes down the same way). Each refund is its own line on the earnings page.
- Statuses: open → awaiting return → resolved, or escalated → resolved; resolutions refunded, partially refunded, replaced, declined. Emails at each step.
- Terms of Use and Seller Agreement rewritten to match, with a new version and effective date.
- Built as: `ProblemReport` (with items, photos and a reference like "P-000001"); the shopper reports at `/account/problems/new/{parcel}` (Cash on Delivery reports also take the GCash or bank account a refund goes to, encrypted). `App\Actions\Problems\ResolveProblem` runs every stall reply and staff decision inside a lock; `Refundable` caps each refund at what's left. Stalls answer at `/vendor/problems`, staff decide at `/admin/problems` (logged, final). `problems:escalate-overdue` (every minute) sends unanswered reports and overdue returns to staff; `problems:confirm-refunds` (hourly) counts a GCash or bank refund as received after 7 days.
- Money: refunds record `items_cents`, `shipping_cents` and `commission_returned_cents` (the commission on the refunded items, all of what's left on a full refund). `from_platform` marks refunds Gooditems sent (PayMongo, and staff refunds on Cash on Delivery): those come off the stall's balance. A stall's own Cash on Delivery refund only lowers the commission it owes. The admin overview's sales and commission subtract problem refunds.
- Shoppers can ask staff to look again within 7 days of a decline, partial refund or replacement, and dispute a Cash on Delivery refund that never came.
- The rules live in one place, the Returns & Refunds Policy at `/refunds` (`resources/legal/refunds.md`), linked from the footer, product pages, checkout, the order page and the order email, and in the sitemap. The Terms keep a summary and the Seller Agreement the stall's obligations. The Terms are version 2026-12-16.2, the Seller Agreement 2026-12-16.4 (settlements, the Cash on Delivery limit and turning it off), the policy 2026-12-16. After launch, `php artisan legal:announce {document} {date}` emails accounts about a change (7 days' notice, 14 for the Seller Agreement), and a page shows "Takes effect on" until then.

### [x] 12. Production readiness
- Sitemap, structured data (Product, Offer, AggregateRating), canonical URLs.
- Image optimisation (resized variants, WebP) and storage on S3-compatible disks.
- Queued mail and jobs, scheduler, rate limiting on auth and checkout, security headers.
- Error monitoring, logging, backups, and a deployment guide (SSR server process included).
- Built as: `/sitemap.xml` (public pages only, cached an hour) and `/robots.txt` from Laravel (private areas blocked in production, everything blocked elsewhere); JSON-LD `Product`/`Offer`/`AggregateRating`/`BreadcrumbList` on product pages and `WebSite`/`Organization` on the home page (`App\Support\StructuredData`, escaped for `<script>`). Search results stay crawlable with `noindex`.
- Images: every upload goes to the `media` disk (`MEDIA_DISK`: `public` locally, `r2` for Cloudflare R2). `HasImageVariants` queues `MakeImageVariants` whenever an image path changes: WebP copies at 400/800/1600px (never wider than the original, plus one at its own width), phone photos turned upright (`exif`). Thumbnails get the 400px copy; boards, the product photo and banners get `srcset`. `php artisan images:variants` fills in missing copies.
- Hardening: named rate limits (sign-up, password reset, search, store applications) answer with a toast, not an error page; `SecurityHeaders` (nosniff, frame DENY, referrer, permissions, COOP, HSTS in production, a nonce-based CSP in report-only mode with reports logged to `csp-*.log`); confirmation and reset emails queued like every other email; `/up` also checks the database; Sentry when `SENTRY_LARAVEL_DSN` is set.
- `docs/DEPLOYMENT.md`: Forge VPS in Singapore, managed MySQL, R2, the four processes (PHP-FPM, queue, scheduler, SSR), the deploy script, the production `.env`, CSP and PayMongo go-live steps, backups and restoring, and a launch checklist.
- Terms of Use (`/terms`), Seller Agreement (`/seller-terms`) and Privacy Policy (`/privacy`): Markdown in `resources/legal` with a version and effective date, filled in from `config/gooditems.php › contact` (`LEGAL_NAME`, `SUPPORT_EMAIL`, `PRIVACY_EMAIL`, `LEGAL_EMAIL`, `SELLERS_EMAIL`, `BUSINESS_ADDRESS`). Sign-up records `terms_version`; a first store application needs the Seller Agreement ticked and records `seller_terms_version`. Linked from the footer, sign-up, checkout and the application form.
- **Before launch:**
  - [ ] Set the real domain emails (support, privacy, legal, sellers) in the production `.env`, and make sure each inbox is read.
  - [ ] Add the DTI or SEC registration and the registered business address (`LEGAL_NAME`, `BUSINESS_ADDRESS`, plus the registration number in the documents).
  - [ ] Set `MAIL_FROM_ADDRESS` to an address on the real domain (like `hello@gooditems.ph`), with SPF, DKIM and DMARC passing.
  - [ ] Have a Philippine lawyer review the Terms of Use, Seller Agreement, Privacy Policy and Returns & Refunds Policy, then bump their `version` and `effective` dates.

### Later (not planned yet)
Product variants · wishlists · vouchers and discount codes · vendor shipping rules per region · courier API integration · chat between customer and vendor · configurable staff permissions / vendor team members (spatie/laravel-permission) · multi-language.
