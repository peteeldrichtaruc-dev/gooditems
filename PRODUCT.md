# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

**Shoppers (primary).** Buyers who care more about quality and trust than the lowest price. Most are urban professionals in Metro Manila, Cebu and Davao, though orders ship nationwide. A second group buys gifts from local makers. They mostly shop on mid-range Android phones, often over mobile data. They're comfortable with GCash and Maya, but many still choose Cash on Delivery.

**Vendors.** Independent sellers and local makers. They apply to open a store, list products, fulfil their own orders (entering courier and tracking by hand) and get paid out minus the platform commission. A vendor is any user who owns an approved store, and they can also shop as customers.

**Platform staff.** Moderators review store applications, moderate products and reviews, and can view orders read-only. Admins do all of that plus categories, commission, payouts, settings and user roles.

## Product Purpose

Gooditems is a multi-vendor marketplace for the Philippines. Independent sellers open a store, list products and fulfil their own orders. Shoppers browse every store, put items from several stores into one cart and pay once. Gooditems earns a commission on each sale. Success means shoppers trust what they buy and come back, and good independent sellers find it worth selling here.

## Positioning

Against Shopee, Lazada and TikTok Shop, Gooditems competes on two things:

1. **Curated independents.** Every store is approved by staff before its products go public. The catalogue favours vetted small and local makers and shops, so quality and trust matter more than catalogue size or the lowest price.
2. **Fairer for sellers.** The commission is lower, the tools are simpler, nobody pays to rank higher, and each seller owns a real store page.

## Operating Context

- Shoppers browse on phones over mobile data, so pages must be fast and light. SSR is on.
- Currency is PHP (₱), stored as integer centavos and shown as `₱1,299.00`. English UI, `Asia/Manila` time zone.
- Payments: Cash on Delivery first and always first-class, then PayMongo (GCash, Maya, cards). Payment is confirmed only by verified webhooks.
- Shipping: each vendor ships their own items with a flat fee per store per order, and enters the courier and tracking number by hand.
- Addresses use the PH format: region, province, city/municipality, barangay, street, postal code and phone.
- Vendors and staff use dashboards at `/vendor` and `/admin` to work through orders, products and moderation queues.

## Capabilities and Constraints

- One checkout becomes one `Order`, split into one `SubOrder` per store. Each vendor fulfils and is paid only for their own sub-order. Commission is recorded on each sub-order.
- Store statuses: pending, approved, rejected, suspended. Only published products from approved stores are public.
- Vendors can't buy, add to cart or review their own products.
- Sub-order statuses run pending → processing → shipped → delivered. Cancelling is allowed before shipping.
- Reviews are allowed only after delivery, once per order item. Vendors can reply once to each.
- Feature scope and order follow `docs/ROADMAP.md`. Items it marks "Later" (variants, wishlists, vouchers, chat, returns, multi-language) are out of scope.
- Stack and engineering rules are in `CLAUDE.md`: Laravel, Inertia, Vue 3 with TypeScript, SSR and Tailwind.

## Brand Commitments

- **Name:** "Gooditems", written as one word with a lowercase i.
- **Voice:** warm and plain-spoken. Friendly, conversational English that feels local without being slangy.
- **Logo:** the Gooditems sign (`resources/images/brand/gooditems-sign.png`): a cream board with a yellow border and four red rivets, "Gooditems" and the tagline "Independent Filipino stores", on kraft. Used as artwork, never redrawn.

## Evidence on Hand

None yet. There are no real stores, products, photography, testimonials, sales figures or press. Use clearly fictional demo data from the seeders. Never invent testimonials, seller counts, ratings or commission figures in the UI.

## Product Principles

1. **Trust before transaction.** Show who the seller is, that they were vetted, and exactly what something costs. Prices, stock, shipping and fees are clear, with no surprises at checkout.
2. **Fast on a mid-range phone over mobile data.** Speed and lightness are features. A heavy page fails the core shopper.
3. **COD is first-class.** Online payments are added alongside it, never pushed as the only proper way to pay.
4. **Sellers are people, not SKUs.** Stores have names, faces and pages of their own, and the platform never sells ranking.
5. **Storefronts sell; dashboards work.** Shopper pages persuade. Vendor and admin tools are clear, dense and fast.

## Accessibility & Inclusion

WCAG 2.2 AA throughout: semantic HTML, labelled inputs, visible focus, keyboard navigation, sufficient contrast and meaningful `alt` text on product images. Check layouts at 375px, 768px and 1280px, and remember that many shoppers are on small Android screens over slow connections.
