# Redesign: "Sunday market" to a clean storefront

Status: **chunks 1 to 9 done** on the `redesign` branch. Reference: the Shopcart mock-up (green top bar, white surfaces, soft grey product tiles, pill buttons).

## What changes, what stays

Changes: colours, type, shapes, layout, components, `DESIGN.md`.
Stays: routes, data model, checkout, payments, payouts, permissions, SSR, accessibility rules (WCAG 2.2 AA).

## Direction

| | Now | New |
|---|---|---|
| Page | Kraft brown | White |
| Header and footer | Tarp blue, scalloped awning | Slim dark green bar, white header |
| Primary action | Sun yellow | Dark green, white text |
| Containers | 2px ink border, square | No border or 1px hairline, rounded |
| Buttons, search, filters | Square | Pill |
| Headings | Condensed uppercase | Sentence case, bold |
| Product picture | Framed in a board | Soft grey rounded tile |
| Price | Red | Ink (red is for errors only) |

Proposed tokens (contrast measured):

| Token | Value | Use | Contrast |
|---|---|---|---|
| `brand` | `#0B3D2E` | Buttons, top bar, links | 12.2 with white |
| `ink` | `#111827` | Text | 17.7 on white |
| `muted` | `#5F6B66` | Secondary text | 5.5 on white, 5.1 on tile |
| `tile` | `#F5F6F5` | Image and category tiles | |
| `promo` | `#FCF1E6` | Hero band | 11.0 with brand text |
| `rating` | `#15803D` | Stars | 5.0 on white |
| `line` | `#D5DAD7` | Decorative hairlines only | |
| `control` | `#7C8681` | Input and filter borders | 3.8 on white |
| `danger` | `#B3261E` | Errors, low stock | 6.5 on white |

## Reference features against what Gooditems has

| In the reference | Plan |
|---|---|
| "50% off" banner | No promo system exists. The hero keeps your real message and search. |
| Model photo in the hero | No photography yet. Use a real product photo, or one you supply and have rights to. |
| "Deals", "What's New" | Nav stays Shop all, Stalls, Sell. |
| Language and location pickers | Skip. English and Philippines only. |
| Heart (wishlist) | Skip. Roadmap "Later". |
| Colour swatches | Skip. Variants are "Later". |
| Type, material, colour, offer filters | Use real filters: category, price, stall, in stock, sort. |
| "Add to cart" on cards | Build it. The basket route exists; cards need the data and states. |
| Item counts on category tiles | Build it. Small query. |
| Was/now price | `compare_at_cents` exists and shows on the product page. Can go on cards too. |
| "Buy now" | Skip for now. It would be a new checkout path. |
| Card fields at checkout | Skip. PayMongo's hosted page takes payment details. |

Gooditems differs from the reference in being multi-vendor: cards keep the store name, and basket and checkout stay grouped by store with each store's shipping fee.

## Chunks

Each chunk ends with type check, lint, Pest, a build, and screenshots at 375, 768 and 1280.

### [x] 1. Foundation
- Rewrite `DESIGN.md` and the design lines in `CLAUDE.md`. Do this first, or later sessions will keep following "Sunday market".
- New semantic tokens in `tailwind.config.js`; rename `kraft`, `tarp`, `sun`, `board` across the code.
- Rebuild base styles in `app.css` (`.control`, `.checkbox`, `.radio`, focus ring); remove `.awning`, `.scallop-up`, `.board`, `.sign`.
- Restyle core components: Button, inputs, Badge, Modal, Dropdown, Pagination, EmptyState, Toaster, Skeletons.
- Check on `/dev/components`.

### [x] 2. Shell
`StorefrontLayout`, `StorefrontMenu`, `SearchForm`, `Wordmark`, `DemoBanner`, footer, `theme-color`.

### [x] 3. Product card and home
- `ProductBoard` becomes `ProductCard` with tile, store name, stars, price, add to basket.
- States: adding, added, sold out, own product, store not taking orders, error.
- Backend: card resource gains compare-at price and can-add flag; category counts. Pest tests for guest, user, owner of the store and another vendor.
- Home: hero, category tiles, new arrivals, stores, seller band.

### [x] 4. Browse and stores
`Browse` (filter pills with popovers, bottom sheet on phones, sort on the right), `Stores`, `Store`.

### [x] 5. Product page
Gallery with thumbnails, price and quantity panel, delivery and payment notes, reviews.

### [x] 6. Basket and checkout
`Basket`, `Checkout` (items and address left, summary right), order placed state.

### [x] 7. Account, auth and the rest
Sign-in pages, profile, account pages, Sell, store application, Legal, Error.

### [x] 8. Vendor and admin
`DashboardLayout`, `DataTable`, `SalesChart` and the dashboard pages. Same tokens, denser layout.

### [x] 9. Brand and polish
New favicon, logo and social image; emails if wanted; full accessibility and responsive pass; remove leftover styles.

## Working notes
- Do the work on a `redesign` branch and merge when chunk 8 is done. Between chunks the site looks mixed.
- Pages are restyled by hand in their own chunk. The rename in chunk 1 only changes class names and colours.

## Open decisions
1. Logo: the current kraft sign with rivets will clash. Default: a simple text wordmark with a small mark, final artwork in chunk 9.
2. Font: keep Barlow (already self-hosted, has ₱) or switch to Inter, which is closer to the reference. Default: Inter.
3. Accent: the reference's dark green, or your own colour. Default: the green.
4. Wording: keep "basket" and "stall", or move to "cart" and "store". Default: "cart" and "store", done in chunk 2 onwards. URLs stay as they are.
