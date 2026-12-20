---
name: Gooditems
description: A weekend market of checked independent Filipino stores; one basket, many stalls.
colors:
  kraft: "#C9A36B"
  kraft-deep: "#A9824A"
  kraft-ink: "#3F311C"
  tarp: "#1D4E89"
  tarp-deep: "#163C6A"
  tarp-soft: "#D5E0EE"
  sun: "#F2C230"
  sun-deep: "#D9A916"
  board: "#FBF8F1"
  board-muted: "#6D6658"
  board-line: "#E4DCCB"
  ink: "#1B1B1B"
  price: "#B3261E"
typography:
  display:
    fontFamily: "Barlow Condensed, Barlow, ui-sans-serif, system-ui, sans-serif"
    fontSize: "4.5rem"
    fontWeight: 800
    lineHeight: 0.95
    letterSpacing: "0.01em"
  headline:
    fontFamily: "Barlow Condensed, Barlow, ui-sans-serif, system-ui, sans-serif"
    fontSize: "3rem"
    fontWeight: 800
    lineHeight: 0.95
    letterSpacing: "0.01em"
  title:
    fontFamily: "Barlow Condensed, Barlow, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 800
    lineHeight: 0.95
    letterSpacing: "0.01em"
  price:
    fontFamily: "Barlow Condensed, Barlow, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 800
    lineHeight: 1.33
    fontFeature: "tnum"
  lead:
    fontFamily: "Barlow, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 400
    lineHeight: 1.625
  body:
    fontFamily: "Barlow, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
  ui:
    fontFamily: "Barlow, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 600
    lineHeight: 1.5
  label:
    fontFamily: "Barlow Condensed, Barlow, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 600
    lineHeight: 1.43
    letterSpacing: "0.08em"
rounded:
  none: "0px"
spacing:
  gutter: "16px"
  gutter-md: "24px"
  board-pad: "12px"
  board-pad-lg: "16px"
  grid-gap: "12px"
  grid-gap-md: "16px"
  section: "48px"
  section-md: "64px"
components:
  button-primary:
    backgroundColor: "{colors.sun}"
    textColor: "{colors.ink}"
    typography: "{typography.title}"
    rounded: "{rounded.none}"
    padding: "0 24px"
    height: "56px"
  button-primary-hover:
    backgroundColor: "{colors.sun-deep}"
  search-field:
    backgroundColor: "{colors.board}"
    textColor: "{colors.ink}"
    typography: "{typography.body}"
    rounded: "{rounded.none}"
    padding: "0 12px"
    height: "44px"
  search-field-lg:
    height: "56px"
  board:
    backgroundColor: "{colors.board}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "{spacing.board-pad}"
  stall-header:
    backgroundColor: "{colors.tarp}"
    textColor: "{colors.sun}"
    padding: "8px 12px"
  site-header:
    backgroundColor: "{colors.tarp}"
    textColor: "{colors.board}"
  stall-strip:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.board}"
    padding: "6px 12px"
  aisle-sign:
    backgroundColor: "{colors.board}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "0 12px"
    height: "44px"
  aisle-sign-hover:
    backgroundColor: "{colors.sun}"
  tag-sold-out:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.board}"
    padding: "2px 8px"
  preview-notice:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.board}"
    padding: "12px 16px"
  dropdown-link:
    textColor: "{colors.ink}"
    typography: "{typography.body}"
    padding: "10px 16px"
---

# Design System: Gooditems

## Overview

**Creative North Star: "The Sunday Market"**

Gooditems looks like a Manila weekend market (Legazpi, Salcedo) that never closes. The page ground is kraft board. The header, footer and seller band are tarpaulin blue, with a scalloped awning hanging under the header. Goods sit on white price-tag boards with a 2px marker-ink border and square corners. Signs are painted in condensed uppercase, prices are red, and the one thing you are meant to press is market-sun yellow. Every store is a numbered stall.

The system explicitly rejects the marketplace-app default: flash-sale banners, coupon clutter, orange marketplace noise, and endless identical rounded tiles with soft shadows. It is a physical, hand-made place, not a SaaS surface.

This world belongs to the storefront, which uses the **brand register** (home, category, product, store, cart, checkout). Vendor and admin dashboards use the **product register**: the same tokens, set denser and plainer (see Layout).

**Key Characteristics:**
- Kraft ground, tarp bands, white boards with a 2px ink border, and square corners everywhere.
- Barlow Condensed uppercase for signs, and Barlow for reading and UI.
- Sun yellow is reserved for the primary action, focus on tarp, and selection.
- Prices are red, exact, with tabular figures, and always come from `Price`.
- Every store carries a stall number. Demo data appears only in the local environment; production shows real content or an empty state, never fictional stores or products.

## Colors

A warm market palette of kraft board, tarpaulin blue and sun yellow, with ink for text and one red used only for money.

### Primary
- **Market Sun** (#F2C230): the primary action fill (Find, Apply to sell, Back to the market), the focus ring on tarp, text selection, and the stall number on its tarp header. **Sun Deep** (#D9A916) is the hover state for a sun fill.
- **Tarpaulin Blue** (#1D4E89): the header, footer, seller band, stall headers and the awning stripes. **Tarp Deep** (#163C6A) is used for dividers and hover inside tarp. **Tarp Soft** (#D5E0EE) is used for secondary text on tarp.

### Secondary
- **Price Red** (#B3261E): amounts, and the low-stock warning ("Only 3 left"). It is also the input caret colour. Use it on board only.

### Neutral
- **Kraft Board** (#C9A36B): the page ground. **Kraft Deep** (#A9824A) is a divider on kraft (the aisle bar's bottom rule) and is never used as text. **Kraft Ink** (#3F311C) is secondary text on kraft.
- **Price-tag White** (#FBF8F1): the fill for boards, inputs, dropdowns and the awning stripe. **Board Muted** (#6D6658) is secondary text and placeholders on board. **Board Line** (#E4DCCB) is the dashed hairline between groups inside a board.
- **Marker Ink** (#1B1B1B): all primary text and every board border. Also used as the fill of the preview notice.

### Contrast pairs (WCAG 2.2 AA, measured)
These pairs pass AA:
- ink on kraft (7.3)
- kraft-ink on kraft (5.4)
- board on tarp (7.9)
- tarp-soft on tarp (6.3)
- sun on tarp (5.0)
- price on board (6.2)
- board-muted on board (5.4)
- ink on sun (10.3)
- ink on sun-deep (7.9)
- ink on board (16.2)
- board or sun on ink

These pairs **fail** and are banned for text: price on kraft (2.8), board-muted on kraft (2.4), and kraft-deep on kraft.

### Named Rules
**The Red Means Money Rule.** Price red marks amounts, scarcity and form errors (always with an icon and words, on board only). It is never a decorative accent, a button or a link colour; destructive buttons are ink.

**The One Yellow Rule.** A sun fill means "press this". Each view has one primary sun action per region. Sun text appears only on tarp or ink.

## Typography

**Sign font:** Barlow Condensed (600, 800), self-hosted woff2 with the latin-ext subset so that ₱ renders. Applied through the `.sign` class: extrabold, uppercase, 0.95 line-height, 0.01em tracking. `.sign` lives in `@layer utilities` so its line-height beats the line-heights bundled with `text-*` sizes. It looks like a hand-lettered market sign.
**Reading and UI font:** Barlow (400, 600), self-hosted. It is a plain grotesque with a little warmth, and it does all the reading.

### Hierarchy
- **Display** (Barlow Condensed 800, uppercase, 3rem mobile → 4.5rem md, line-height 0.95): one hero headline per page only.
- **Headline** (800, uppercase, 2.25rem → 3rem; 3rem → 3.75rem for the seller band): section signs ("Walk the aisles", "Fresh on the boards").
- **Title** (800, uppercase, 1.5rem; 1.125rem to 1.25rem for aisle signs and footer headings): names on boards, basket headings and button labels. **Stall names** are the exception: 600 weight at 1.5rem, uppercase, so the name reads as a label beside the price rather than a headline. Stall labels ("Stall 14") are sign text-lg.
- **Price** (Barlow Condensed 800, 1.5rem on product boards, 1.875rem for totals, tabular figures, price red): every featured amount. Line-item amounts inside a basket use body size and ink.
- **Lead** (Barlow 400, 1.125rem, line-height 1.625, max about 65ch): section explainer copy, in kraft-ink on kraft. The hero line steps from 1rem on mobile to 1.25rem at md so the search and aisles stay in the first viewport.
- **Body** (Barlow 400, 1rem, 1.5): product names (600, snug), descriptions and line items.
- **UI** (Barlow 600, 1rem): header links, account and basket, and the proof list.
- **Label** (Barlow Condensed 600, uppercase, 0.875rem, 0.08em tracking, board-muted): the stall line that heads each store group inside a basket ("STALL 14 · KAPE NI LOLA"). It never appears above a heading.

**The Painted Sign Rule.** Condensed uppercase is reserved for signs: headlines, names, prices, buttons and stall labels. Paragraphs, inputs and form labels are always Barlow in sentence case. Product titles follow the same rule: Barlow in sentence case, with only proper nouns capitalised ("Kapeng barako whole beans, 250 g", "Inabel throw blanket").

**The No Eyebrow Rule.** Nothing sits above a heading as a small tracked label (no eyebrows or kickers). If a heading needs context, put it in the heading itself or in a strip that is part of the board (like the product board's stall strip).

## Layout

- The container is `max-w-market` (80rem), centred, with gutters of 16px (24px at md and up).
- Sections stack on kraft with 48px top padding (64px at md and up). The hero uses 32px/48px top padding.
- Grids use gaps of 12px (16px at md). Product boards run 2 columns from mobile and 4 at lg. Stalls run 1 → 2 (sm) → 4 (lg). On mobile, product boards start at the fold.
- Breakpoints are Tailwind's defaults (sm 640, md 768, lg 1024). Every layout is checked at 375, 768 and 1280.
- Tap targets are at least 44px (header actions h-11, aisle signs h-11, search h-11/h-14). Account and basket stay right-aligned (`ml-auto`) whether or not the header search shows.
- Aisles appear once per page. The layout's aisle strip (sign links under the awning) shows by default. A page that renders its own aisle row passes `:aisle-nav="false"`; home does this and puts aisle signs under the hero search.
- Horizontal rows that scroll on mobile (aisle strip, aisle signs) use `.scroll-cue`. It hides the scrollbar and fades the right edge (mask, black 85% → transparent) below 768px to show there is more. From md up the mask is off and the aisle signs wrap.
- `.scroll-cue` also adds a trailing `::after` spacer (`flex: 0 0 4.5rem`, off at md and up) so the last item scrolls clear of the fade.
- **Product register (vendor and admin):** use the same palette and tokens, with a board or ink ground for tables, Barlow for all UI and headings, and tighter spacing. Leave out the awning, scallops and sign-scale (display or headline) type. Signs at title size or below are allowed for page titles only.

## Elevation & Depth

The world is flat, and depth comes from borders and colour bands, not shadows. There is a single shadow token.

**Shadow Vocabulary**
- **lift** (`0 8px 20px -8px rgb(27 27 27 / 0.45)`): appears on a board only on `:hover` or `:focus-within` (product board, stall), together with a 3px rise from its `.lift` wrapper (see Motion), on the open dropdown panel, and on toasts (they float over the page). Small boards that act as buttons (aisle signs) fill with sun on hover instead of lifting. It means "you can pick this up". Nothing rests with a shadow.

**The Pinned Board Rule.** Boards lie flat until the shopper reaches for them. A shadow in a resting state is a bug.

## Shapes

- Every corner is square (0px radius), on boards, buttons, inputs, tags and dropdowns. No `rounded-*` appears anywhere in the storefront.
- Borders are `border-2` (2px) in ink on every board, button and input. Inside a board, the image is framed by 2px ink rules above and below, and line groups are separated by a 1px dashed board-line.
- **Tags** are small square rectangles: an ink fill with board text ("Sold out"), or a board fill with a 1px ink border ("No photo yet").
- **Awning** (`.awning`, 20px; `.awning-sm`, 12px inside stall cards): repeating tarp and board stripes, masked into scallops, hanging under a tarp band.
- **Scallop-up** (`.scallop-up`, 12px): tarp scallops rising out of kraft into a tarp band (the seller invitation).
- Icons are Lucide (`lucide-vue-next`) at stroke 2 inline and stroke 1.25 to 1.5 at large sizes, always `aria-hidden` next to a text label.

## Motion

Motion means the market at work: boards going up as you walk the aisles, and a board you reach for lifting off the table. It is never ambience. No animation library; CSS transitions plus the `v-reveal` directive.

**Tokens** (Tailwind `transitionDuration` / `transitionTimingFunction`):

| Token | Value | Use |
|---|---|---|
| `duration-feedback` | 150ms | Press, toggle, colour change on a control |
| `duration-state` | 200ms | Hover/focus lift, menus, routine state change |
| `duration-reveal` | 320ms | Scroll reveal of a board or section |
| `ease-market` | `cubic-bezier(0.16, 1, 0.3, 1)` | Every transition. No bounce or elastic curves |

Exits run at `duration-feedback` or faster. The Breeze `Dropdown` transition (200ms in, 75ms out) is within these bounds.

**Scroll reveal (`v-reveal`, storefront only)**
- `v-reveal` reveals one element; `v-reveal.stagger` reveals each direct child of a list or grid, 60ms apart, capped at 240ms.
- The movement is a fade plus a 12px (`0.75rem`) rise over `duration-reveal` with `ease-market`. Opacity and transform only, so there is no layout shift.
- Progressive enhancement: the SSR and no-JS HTML is fully visible. On the client the directive hides only elements that start **below the fold** at mount, reveals each **once**, then unobserves it and removes its classes. Anything on screen at first load never animates.
- Reveal content, not chrome: product and stall grids, the example basket, the seller band's content. Not headings, the header, the aisle row, notices, tarp colour bands or anything in the first viewport.
- One shared IntersectionObserver for the whole page (threshold 0, bottom margin -48px: an item reveals once it is 48px into view). Cleanup listens only for the element's own `transform` transitionend, with a timeout fallback.

**Hover lift (`.lift`)**
- Wrap a board that links somewhere (product board, stall) in an element with `.lift`. The wrapper stays still and keeps the pointer target; its child rises 3px and gains the `lift` shadow over `duration-state`, and settles back over `duration-feedback`. The shadow comes only from `.lift`, never from a `hover:` class on the board, so rise and shadow share one trigger.
- Lift on `:hover` only on hover-capable pointers (`@media (hover: hover)`), and always on `:focus-within` so keyboard users get the same signal.
- Small boards that act as buttons (aisle signs) fill with sun instead of lifting.

**Feedback**
- `.bump` (300ms scale to 1.25 and back, `ease-market`) plays once on a counter that changed, such as the basket count after an add.
- Add to basket: the button acknowledges the press within `duration-feedback` (sun-deep fill), swaps its label to "Added" with a Lucide Check for about 2 seconds, and the header basket count plays `.bump`. Errors (out of stock, own product) show in words next to the button, never as a shake.

**Reduced motion** (`prefers-reduced-motion: reduce`)
- No movement anywhere: reveals are skipped (content is simply there), the lift transform and `.bump` are off.
- State feedback stays: the hover/focus shadow, colour fills and label swaps still happen.

**Dashboards (vendor, admin)**: feedback motion only. Toasts, menus, dialogs and state changes at `duration-feedback` or `duration-state` with `ease-market`. No `v-reveal`, no `.lift`, no entrance choreography.

**Don't** animate width, height, top, left or margins; add parallax, looping or autoplaying motion; stagger more than one list per viewport; or reveal anything the shopper needs in order to act (search, prices in the basket, the primary button).

## Loading & feedback
SSR pages arrive with their data, so the first paint is the real page. Loading states exist only for what happens after it: navigating, sending, and content that loads late.

**Principles**
- **Never skeleton what's already rendered.** Skeletons are only for content that loads after the page: Inertia deferred props (`<Deferred>`), partial reloads, lazy sections and "load more". Never add one to SSR content just for show.
- **No flicker.** Disable a control the moment it's pressed, but show any spinner, skeleton or overlay only if the wait passes **200ms**; once shown, keep it for at least **300ms**. `useDelayedFlag` (`resources/js/composables`) is the one implementation: disable from the raw busy value, show feedback from the delayed flag.
- **Reduced motion.** No spinning and no shimmer: the spinner stands still and skeletons hold a static fill.
- **Accessible.** `aria-busy` on the busy control or region; buttons keep their label as their accessible name (the visible loading label is `aria-hidden`); status goes to the shared polite live region (`announce()` in `resources/js/announcer.ts`, rendered by `Toaster`, which every layout mounts).

**Which state where**
| Situation | Feedback |
|---|---|
| Page navigation (links, filters, pagination) | Inertia's progress bar: 3px sun strip on the top edge, 200ms delay, no glow or spinner (`#nprogress` in `app.css`). No custom navigation loader. |
| Sending (form submit, `router` post/put/delete, search) | The control that sent it: `Button` `loading` with a `loadingLabel` that names the action in progress ("Save" → "Saving…", "Delete account" → "Deleting account…"). Without one it says "Processing…". A busy control never keeps its own label beside the spinner. Icon buttons use `replace`: the spinner takes the icon's place. |
| Content that loads after the page | A skeleton shaped like the real content (see Skeleton). |
| An action that changes the whole session (logging out, placing an order) | `LoadingOverlay`. |

**Double submits.** The busy control disables at once (a disabled submit button also blocks Enter in the form), and every submit handler returns early while its form is processing. A list action that can run on several rows (reordering) allows one request at a time and marks the row that's working.

**Width.** `BusyLabel` stacks the idle label and the busy content (spinner + loading label) in one grid cell, so a control is always as wide as the wider of the two and nothing moves when it turns busy.

**Skeletons.** `Skeleton` is the one primitive: `block` (give it a size or aspect), `text` (one line of the surrounding type: place it inside an element with the real content's font classes, so it is exactly as tall as that line), `line` (a fixed h-4 bar) and `circle`. Tones: `board` (board-line on a board), `kraft` (on the page), `dark` (on ink or tarp strips). It is `aria-hidden` and square-cornered like everything else; the pulse is Tailwind's gentle `animate-pulse`, starts only after the loading delay and never runs with reduced motion. No shimmer gradients.
- **Mirror the real component, don't sketch it.** A skeleton for a card is built from the card's own frame, strips and type classes, with `text` skeletons where the words go (`ProductBoardSkeleton`, `StoreStallSkeleton`). Measured under Slow 4G, the related-products skeleton list is within a few pixels of the loaded one at 768 and 1280px; on phones names that wrap to three lines add one line.
- **Count.** Show as many skeletons as the real list will usually have (the related grid shows 4: its maximum).

**Overlay.** `LoadingOverlay` (`show`, `message`) is for actions that change the whole session: signing out now, placing an order in chunk 5. Never for ordinary saves.
- **Look:** a kraft/90 scrim over the page and one centred board card (max-w-sm) with a tarp strip and the small awning on top, a tarp spinner and the message as a 3xl sign ("Signing you out…"). Fades in (state duration) and out (feedback duration).
- **Behaviour:** the page behind goes `inert` the moment the request starts; the overlay itself follows the loading delay and minimum, so a fast action never flashes it. When it shows, focus moves into the card (`role="dialog"`, `aria-modal`, `aria-busy`) and the message is announced through the overlay's own live region (the shared announcer is inside the inert page). It's teleported to `<body>` and renders only in the browser.
- **Failure:** the request's error callbacks close it, the page un-inerts, focus returns to the control that started it (if it's still there) and an error toast says what to do. Inertia's default error page is suppressed. See `resources/js/logout.ts`: one shared `logOut()` and `signingOut` flag for every logout button, with the overlay mounted once in each layout.

**Recipe: a deferred section** (lists, tables, dashboard figures in later chunks)
1. Server: wrap the prop in `Inertia::defer(fn () => …)` (group related props: `Inertia::defer(fn, 'stats')`). Pass a cheap boolean if the section might not exist at all (`hasRelated`), so no space is held for nothing.
2. Page: keep the section heading outside `<Deferred data="…">`; inside, the `#fallback` slot renders the skeleton list in the same grid classes as the real list, with `aria-busy="true"` on the list and a `sr-only` `role="status"` line ("Loading more from this aisle…").
3. Type the prop as optional (`related?: T[]`, undefined until it loads). If it loads empty, drop the section rather than leaving a hole.
4. Test it with `->missing('prop')` on the first response and `->loadDeferredProps(fn ($reload) => …)` for the content.
- **Tables (dashboards):** the real `<thead>` and caption render at once; the fallback is 5 rows of `text` skeletons in the real cell classes.
- **Dashboard figures:** the label renders at once; the number is a `text` skeleton inside the figure's type classes.
- **Load more:** keep what's loaded, append one row of skeletons after it while the next page arrives, and put `aria-busy` on the list.
- **Partial reloads** (`router.reload({ only })`) that refresh content already on screen keep the old content visible (no skeleton) and mark the region `aria-busy`; only content that isn't there yet gets a skeleton.

## Components

### Button (`Button`)
One component for every button and button-styled link (`href`, optional `method`). Variants: **primary** (sun fill, "press this", one per region), **secondary** (board fill, board-line hover) and **danger** (ink fill, tarp-deep hover; for destructive actions, whose label names the action: "Suspend store", never "OK"). Square, 2px ink border. Storefront: `.sign`, h-12/text-xl (md) or h-11/text-lg (sm). Dashboards: Barlow 600, h-11 (md) or h-9/text-sm (sm, dense table rows only). `loading` (bind it to `form.processing` or a `useBusy` flag) disables it at once and sets `aria-busy`; the spinner and optional `loadingLabel` ("Saving…") appear only after the loading delay, and the button keeps its width (see Loading & feedback). A button link with `method` tracks its own request. Buttons that never load leave `loading` unbound, so no room is reserved. Disabled is a board-line fill with board-muted text and border; busy is not disabled-looking: it keeps the variant's fill (no hover) with the spinner, because it's working, not unavailable. The large hero variant below predates it.

### Primary button (sun)
A painted sign you can press. It has a sun fill, ink text in `.sign` style, a 2px ink border, square corners, and is h-14/px-6/text-2xl (large) or h-12/px-5/text-xl. On hover the fill is sun-deep (`transition-colors`). Focus uses the global ring. It holds a Lucide arrow where it navigates. Used for Find, Apply to sell and Back to the market.

### Search form (`SearchForm`)
A board-white field joined to a sun **Find** button. Both have 2px ink borders, and the field drops its right border so the two read as one bar. Sizes are `md` (h-11) and `lg` (h-14, hero only). The field shows a muted Lucide Search icon, and placeholder copy names real goods ("Search coffee, stoneware, bayong…"). The focus ring is on the wrapper: ink normally, sun with `on-tarp`. It is a plain GET form, so it works before JS loads.

### Board (`.board`)
The market's only container: board fill, ink text and a 2px ink border. **Never nest a board in a board.**

### Product board (`ProductBoard`)
A product on a board, built top to bottom:
1. A **stall strip** across the top: ink fill, "STALL 14" in sun sign type (1rem), and the store name in board colour (0.875rem, truncated).
2. A square `ProductImage` framed by 2px ink rules above and below.
3. The product name (Barlow 600).
4. A `Price` (sign 2xl) and a stock line.

Stock states:
- **In stock:** red price, board-muted "In stock".
- **3 or fewer:** red price, "Only N left" in price red, weight 600.
- **Sold out:** board-muted price and an ink "Sold out" tag. No opacity fade.

The whole board is one link, stretched from the name, so it is one tab stop. Hover or focus-within adds lift and underlines the name.

### Store stall (`StoreStall`)
A board with a tarp header strip ("STALL 14" in sun, and "Checked by Gooditems" in board with a sun BadgeCheck), then `.awning-sm`, the stall name (sign 3xl), what they sell, and "Ships from {town}" with MapPin. It uses the same stretched-link and lift behaviour as the product board.
- **On the Stalls page** it also takes the logo (56px square, 1px ink border, beside the name), the stars with "4.6 (18)" once rated, the product count ("12 products", or "Stocking the stall" with none yet) with Package, and "Online payment only" with CreditCard when the stall can't take Cash on Delivery. The facts sit in one muted list at the foot of the board. The home page passes none of these.

### Stalls page (`/stores`)
- The aisle strip, then a sign h1 "Stalls", one line on what a stall is, and a search board (`role="search"`): "Stall name", "Sells in aisle" (every aisle, or one, subcategories included) and a sun "Show stalls", with "Clear" once a filter is on. One row from 768px. Filters live in the URL.
- A semibold count announced politely ("4 stalls", "1 stall named like “luwad”, selling Kitchen & table"), then `StoreStall` boards (1 column, 2 from 640px, 3 from 1024px), newest stall first, 12 a page with `Pagination`.
- Empty: with no stalls at all, `EmptyState` "The first stalls are setting up" → Sell on {app}; with nothing matching, "No stalls match" → See every stall. The search board hides when there are no stalls.
- Filtered results are `noindex`; the canonical address keeps only the page number.

### Aisle sign
It has two forms:
- **Layout strip:** a sign link (text-lg, ink) that underlines on hover.
- **Home aisle row:** a small board, h-11 with px-3, holding a Lucide category icon (20px, stroke 1.75) and the name as a sign text-lg with no wrap. It fills with sun on hover (`transition-colors`).

Both forms sit in a `.scroll-cue` row.

### Price (`Price`)
The only way to show money. It takes integer centavos (`cents`) and renders `₱1,299.00` (en-PH, PHP, 2 decimals), with tabular figures and no wrap. Never format money anywhere else, and never pass floats.

### Product image (`ProductImage`)
It has a square aspect, 600×600 dimensions, and lazy loading unless `eager`. Without a photo, or if the image fails, it shows a tinted fallback (sun, tarp, kraft or price tone) with a small Lucide icon (1/5 of the width, stroke 1.5) and a `role="img"` alt. An optional `label` adds a visible tag below the icon. `ProductBoard` passes "No photo yet" (shown only on the fallback) and uses the alt "… (no photo yet)".

**Sizes (resized copies).** Every upload gets WebP copies at 400, 800 and 1600px, plus one at its own width when it's smaller (`App\Support\Media`, made by a queued job). Until they exist the original shows, so nothing ever breaks.
- Small pictures (thumbnails in lists, baskets, orders and dashboards; logos; the gallery's thumbnail buttons) get the 400px copy straight from the server as `*_url(400)`. No `srcset` is needed.
- Pictures that grow with the layout pass `srcset` and a `sizes` that matches the grid: product boards `(min-width: 1024px) 300px, (min-width: 768px) 33vw, 50vw`; the product page's main photo `(min-width: 1280px) 600px, (min-width: 768px) 50vw, 100vw`; store banners `(min-width: 1280px) 1200px, 100vw`. A new grid with different column widths writes its own `sizes`.
- Sharing tags and structured data use the original JPEG or PNG, not a WebP copy.

### Problem reports (shopper: `Pages/Account/Problems`)
Brand register, one board form like the review form.
- **On the order page:** each delivered parcel shows a "Report a problem · until {date}" link. Once something is reported, the link becomes the report's reason and status.
- **Form sections, in order:** what happened (radio cards, two columns from 640px); which items (a checkbox per line, and a stepper when more than one was bought; the stepper wraps under the name on phones); a note; photos (dashed 96px "Add photo" tile, previews with a 44px remove target, up to 3); what you'd like (radio cards, each explaining how it would be paid); and for Cash on Delivery, where a refund should go (the payout-account fields). It ends with a line saying it's a request and when our team steps in.
- **"Never arrived":** ticks every item at full quantity.
- **Report page:** "What happens next" comes first (who has to act, and by when, with a `<time>`), then what was reported. The status badge uses sun for waiting on someone, tarp for a return in progress, and neutral once resolved.

### Stall problem replies (`Pages/Vendor/Problems`)
Product register.
- **Where it shows:** a **Problems** sidebar item with the count waiting on the stall (a reply, or a returned item to deal with). On the seller order page, the problem sits above everything: a 2px ink border on a light sun ground while the stall has to act, a plain hairline once it doesn't.
- **List:** tabs Needs a reply, Coming back, With our team, Resolved. "Needs a reply" sorts by deadline, and an overdue one says "Reply overdue" in price red.
- **Reply page:** the reply comes first, then what the shopper reported (with SKUs, "1 of 2", photos) beside the parcel's money ("Still refundable") and a "So far" history.
- **Five radio cards** (Full refund with its amount, Partial refund, Send a replacement, Ask for it back first, Decline). Picking one opens one small form under the cards; "Not now" closes it. Once a returned item is marked received, only refund and replacement remain.
- **Cash on Delivery refunds** show the shopper's account in full in a muted box ("Send it to the shopper's GCash", the number, the name), then how it was sent and the receipt reference. Online refunds say PayMongo sends it back.
- **Earnings:** each refund after a report is its own line: the parcel (linking to the report), what was refunded, the commission back, and what it does to the balance (−share for online, +commission for Cash on Delivery).

### Staff problem decisions (`Pages/Admin/Problems`)
Product register, for moderators and admins.
- **List:** tabs Waiting for us (the queue, longest waiting first, "waiting 2 days"), With the stall, and Resolved. The sidebar count is what's waiting for us.
- **Report page:** why it's here comes first, in the same 2px ink box on light sun as the stall's notice (the escalation reason, since when, and the shopper's words). Then the decision: four radio cards (Full refund with its amount, Partial refund, Replacement, Decline) in two columns, the amount and, on Cash on Delivery, the shopper's account and receipt reference, then a required reason. Below: both sides' story and the parcel's money.
- **After deciding:** a hairline box "Decided: {resolution}" with who, when and the reason. The shopper and the stall see the reason with "This decision is final in the app."
- **Shopper side:** a resolved report the shopper can still question ends with "Not put right? Ask our team to look" (until a date), which opens a note. A GCash or bank refund line asks "Did it arrive?" with "It arrived" and, for the stall's own refunds, "It never arrived".

### Legal pages (`Pages/Storefront/Legal.vue`)
The Terms of Use, Seller Agreement, Privacy Policy and Returns & Refunds Policy, in the Read register.
- **Layout:**
  - a row linking the four documents (the current one isn't a link);
  - a sign heading, the one-line summary and "Effective {date}" ("Takes effect on {date}" in bold for an announced future version);
  - on large screens, an "On this page" contents list in a sticky side column, with a "Questions?" email under it (privacy questions go to the Data Protection Officer, the rest to legal);
  - the text in `.legal-prose`: a readable measure, sections as sign headings above a dashed kraft rule, discs and numbers for lists, underlined links.
- **Text:** never typed in Vue. It's Markdown in `resources/legal`, filled in on the server from `config/gooditems.php › contact`. Emails are `mailto:` links.
- **Print:** the navigation and contents list hide.
- **Where people agree:**
  - sign-up: a line under the button, with no checkbox;
  - checkout: a line by Place order;
  - a first store application: a required checkbox that states the commission.
- **Returns & refunds links:** footer "Returns & refunds"; on the product page a line in the facts list ("7-day problem reporting · Returns & refunds", with a rotate icon); a sentence by Place order; "How returns and refunds work" under a parcel's report link; a line in the order email.
  - The footer's bottom bar links all three documents and the help email.
  - Under the © line ("© {year} {app name}. All rights reserved.", the year in Manila time from the server), "Designed and built by {name}" from `config/gooditems.php › credit` (`CREDIT_NAME`, `CREDIT_URL`; empty name hides it). The name is a board-cream underlined link (sun on hover) that opens a new tab, `rel="author noopener"`, with a hidden "(opens in a new tab)". Storefront only; the dashboards have no footer.

### Error pages (`Pages/Error.vue`)
These cover 403, 404, 419, 429, 500 and 503, rendered from `bootstrap/app.php`. While `APP_DEBUG` is on, server errors keep Laravel's debug page.
- **Layout:** a stripped storefront shell: the tarp band with the wordmark, then the awning, then one centred `board` (max-w-2xl) with the small awning.
- **Content:** a Lucide icon (kraft-ink, stroke 1.5), a sign heading that says what happened in market words ("This stall isn't here"), and one sentence saying what to do. "Error 404" sits in small text at the bottom for support. There's no eyebrow above the heading.
- **Actions:**
  - 404 adds the search box.
  - 419, 429, 500 and 503 add a sun **Try again** button that reloads.
  - 403 adds **Log in**, only for guests.
  - Every page has **Back to the market** as a board-coloured secondary button.
- **Plain links:** after an error, a full page load is the safest way back, so the links are plain `<a>` tags.
- **No shared props:** the page can't rely on them, because unknown addresses never reach the web middleware. That rules out the account menu, the basket and the aisle row. It gets `status`, `appName` and `ziggy` from the handler, and falls back to Laravel's plain page if even that fails.
- **Indexing:** always `noindex`.
- **Expired forms:** an expired form (419) during an Inertia visit isn't sent here; the page handles it with a toast.

### Site header and footer (`StorefrontLayout`)
These are tarp bands with `.on-tarp`. The header holds the Wordmark (the sign board, below), the main links from 1024px, search (md and up, or a second row on mobile unless the page has its own), and then, pinned right and never shrinking, the account dropdown or Log in and Basket (with a sun count badge only when the count is above 0). The account name, "Sign up" and the "Basket" label show from 1280px; below that the icons carry screen-reader names.
- **Wordmark (`Wordmark`):** the brand artwork, not text: the flat mark (bag, tag and word) from `resources/images/brand/gooditems-logo.png` (never redrawn), placed on a flat board (square, 2px ink border, no rivets) so it reads on tarp. The sizes live in `resources/images/brand/generated/`, imported through Vite so they're hashed. Each is a `<picture>`: WebP with a PNG fallback, 1x and 2x, width and height set (no shift), alt = app name; the surrounding link keeps "{app} home".
  - `header` (storefront and error pages): the mark on its board, 140×44, `fetchpriority="high"`. The tagline is left out because it would be specks at this size, and the footer blurb carries it. The header stays 72px tall.
  - `compact` (dashboard sidebar and phone bar): the same board at 102×32, beside the area name.
  - `sign` (footer): the same board at 199×64, lazy-loaded, its link `inline-block` so the focus ring hugs it.
  - The board is square and flat, so it sits on tarp blue or ink without a shadow. The sun focus ring goes around the link.
- **Main links:** "Shop all" (current on all products and the aisles), "Stalls" (on `/stores` and each stall) and "Sell on {app}" (hidden once the person has a store in any state; the account menu links to their seller pages instead). Sign text-xl in board, sun on hover; the current page gets `aria-current="page"` and a 2px sun underline. No other colour.
- **Menu (`StorefrontMenu`), below 1024px:** a Menu button (icon, with the word from 640px) before the account icon. It opens a native `<dialog>` (focus stays inside, Escape or a tap outside closes it, focus returns to the button) holding a tarp panel from the top: "Menu" in sun with a 44px close button, the three main links as sign text-3xl rows (48px tall, current one underlined in sun), then "Aisles" and each aisle (44px rows). It closes on any page change. It drops 8px in `duration-feedback`, and just appears with reduced motion.
- **Footer "Shop" column:** Shop all and Stalls first, then four aisles. Header links are Barlow 600 and turn sun on hover. The awning follows, then the aisle strip (unless `aisleNav` is false). The footer has three columns: blurb in tarp-soft, then sign headings in sun. A skip link (sun, sign) is first in the tab order.

### Dropdown (`Dropdown`, `DropdownLink`)
A board panel with a 2px ink border and lift, square corners, w-48. Links are Barlow 1rem in ink, sun/40 on hover and sun/60 on keyboard focus. It closes on Escape.

### Empty state (`EmptyState`)
An empty stall being set up: the awning is up but the table is bare. It is **not a board**: a 2px dashed kraft-deep outline on kraft, with `.awning-sm` across the top edge. Inside, a Lucide icon (48px, stroke 1.5, kraft-ink), a sign title (3xl, 4xl from md), one or two plain sentences in kraft-ink (max-w-prose), and one sun button. On mobile it stacks left-aligned; from md the icon, text and button sit in one row.
- Every storefront section that lists things has one. It replaces the list in place under the section heading, so the page keeps its order and rhythm.
- The title says what's missing in market words ("The boards are still bare", "No stalls open yet"); the body says when it will fill and why, with no invented numbers, dates or claims.
- The action is the one thing that fills the section. On the home page that is **Sell on Gooditems** → `route('sell')`. A shopper-facing list that a shopper can fill (basket, saved addresses) points at shopping instead.
- Empty navigation is hidden, not explained: the aisle row, the layout aisle strip and the footer Shop column disappear when there are no categories.
- Supporting content that needs data (the example basket) drops out and its text takes the full width.


### Dashboard shell (`DashboardLayout`)
The product-register frame for `/admin` (and `/vendor` from chunk 1). Pass `area` and `title`; pages put content in the default slot and page actions in `#actions`.
- **Sidebar** (lg and up): ink, 16rem, sticky full height, with an `.on-ink` sun focus ring. The wordmark sits with the area name ("Admin") in Barlow 600. Nav items are h-11 rows of Barlow 600 with a 20px Lucide icon. The current page is an inverted board fill (`bg-board text-ink`, `aria-current="page"`); hover is a tarp fill. The footer of the sidebar shows the name and role label, "Back to the shop" and "Log out".
- **Below lg:** an ink bar (h-14) with the wordmark and a "Menu" button that discloses the same sidebar in the flow (`aria-expanded`, `aria-controls`). Escape closes it and returns focus to the button; navigating closes it. No overlay, no animation.
- **Work area:** board ground. A page header with the title as a sign at `text-2xl` (the only sign in the dashboard) over a 1px board-line rule, then content with 16px gutters (32px at md).
- **Navigation is filtered by abilities:** each item may name an `auth.can` ability; items without one show for everyone who can open the area. Never filter by role.
- **Inside dashboards:** section headings are Barlow 600 `text-lg`; secondary text is board-muted; quiet panels use a 1px board-line border (not the 2px ink board border); empty queues are a quiet panel with a Lucide icon, a 600-weight line and one plain sentence, not the storefront `EmptyState`.

### Register (`provideRegister`, `useRegister`)
Components that look different per register read it from `Components/register.ts`. `DashboardLayout` provides `product`; everything else is `brand`. Pages never pass a register prop.

### Form field (`Field`) and controls (`TextInput`, `SelectInput`, `TextareaInput`, `Checkbox`)
- `Field` owns the label, optional hint, optional error and the wiring: its slot gives `control` (`id`, `aria-describedby`, `aria-invalid`) to bind on the control. Labels are Barlow 600 in sentence case; "(optional)" marks optional fields (required is the default). Hints are board-muted text-sm above the control. Errors sit below it: price red, 600, text-sm, with a Lucide CircleAlert, written as problem plus fix ("That store name is taken. Try adding your town.").
- Controls share `.control` (app.css): h-11, square, 2px ink border, board fill, board-muted placeholder, global focus outline (the forms plugin's blue ring is cancelled). Invalid: price-red border. Disabled: board-line fill, board-muted text. Select is native with a Lucide chevron; textarea resizes vertically.
- `Checkbox` is a 20px square (`.checkbox`): board box, ink fill when checked. With slot text it renders its own 44px-tall label.
- `Switch` is for an on/off setting saved with its form: a native checkbox with `role="switch"`, drawn as a square 48×28 track (2px ink border; board-line when off, tarp when on) with a 20px square knob (ink when off, board when on) that slides in `duration-feedback` (no slide with reduced motion). The focus outline is drawn on the track. The name is semibold beside it; an optional `#hint` slot sits under the name, lined up with it, and is read with the switch. Use it for settings, never for actions that happen at once.
- **Forms sit on a board** (2px ink border, board fill, p-5/p-6), because error red fails contrast on kraft. Fields stack with 20px gaps; actions end the form, primary first.

### Badge (`Badge`)
A small square tag for a status or fact; the text always says it, colour only supports it. Tones: **neutral** (board, 1px ink border: drafts, facts), **tarp** (tarp-soft fill, tarp-deep text: approved, published), **sun** (sun fill: needs attention, pending review), **ink** (ink fill: blocking, sold out, suspended, rejected). Storefront: Label style (condensed 600, uppercase, 0.08em). Dashboards: Barlow 600 text-sm, sentence case.

### Table (`DataTable`) and pagination (`Pagination`)
- Dashboards only. Columns are declared once (`key`, `label`, `align`, `srOnlyLabel`); cells print the value unless the page gives `#cell-{key}`. A visually hidden `<caption>` names every table. Header row on board-line/60, rows split by 1px board-line, a faint board-line hover. Numbers align right with tabular figures.
- Wide tables scroll sideways inside a keyboard-focusable, `relative` region (so sr-only text stays inside it and never widens the page).
- States: `loading` shows four skeleton rows (board-line bars, pulsing only when motion is allowed); no rows shows `#empty` or `emptyText` in one centred cell, written to teach ("No stores match these filters. Clear the filters to see every store.").
- `Pagination` takes Laravel's paginator array (`Paginated<T>` in types; build it with `->paginate()->through(fn ...)`). It says where you are ("21–40 of 134 stores", or "Page 2 of 7"), always shows Previous and Next, shows numbered pages from sm, marks the current page with an ink fill and `aria-current`, and renders nothing for a single page.

### Modal (`Modal`)
Native `<dialog>` (focus trap, Escape, focus returns to the opener). Board panel, 2px ink border, ink/60 scrim, optional `title` that labels it, a 44px close button. Bottom sheet on mobile, centred from sm. Opens with a fade and 8px rise over `duration-state` (fade only with reduced motion). Use it only for confirmations that protect something (destructive or irreversible); everything else is inline.

### Toasts (`Toaster`, `resources/js/toasts.ts`)
- Server: `Inertia::flash('toast', ['type' => 'success'|'error', 'message' => '…'])` before redirecting. Flash data is one-time and stays out of browser history.
- Client: a store fed by Inertia's `flash` event (registered once in app.ts), so toasts survive the page swap after a redirect; each layout mounts one `Toaster`.
- A board panel with 2px ink border and lift at the bottom of the screen (full width on mobile, 24rem bottom-right from sm), newest three only. Success: tarp CircleCheck, `role=status`, leaves after 6 s, paused on hover and focus. Error: price-red CircleAlert, `role=alert`, stays until dismissed. Messages are full sentences that say what happened ("Store details saved.").

### Demo site notice (`DemoBanner`)
- Only while `DEMO_MODE` is on (`config('gooditems.demo')`, shared as `demoBanner`). A slim full-width strip above everything else on every layout: storefront (and so the auth pages), the seller and staff dashboards, and the error pages.
- Board fill, ink text, a 1px ink bottom border, py-1.5, text-sm centred under the site's market width (`max-w-market`), no icon. Informative, not an alarm: no sun or price red. It fits on one line from md up and wraps to two lines at 375px, so the header stays near the top of the viewport.
- `role="note"` with the label "Demo site notice". Not dismissible (it's a safety notice) and rendered in the server HTML, so nothing shifts on load. Never animate it.
- In the dashboards it pushes the sticky sidebar down at the top of the page, so the sidebar's account block (name, Back to the shop, Log out) sticks to the bottom of the screen to stay in view.

### Notice (`Notice`)
A status line inside a board: something happened ("We sent a new link") or something to know ("Your email isn't confirmed yet"). Tarp-soft fill with a 4px tarp left rule, ink text and a tarp Lucide icon (CircleCheck for success with `role=status`, Info for info). It sits above the form it belongs to. Never for errors: those go on the field (`Field`) or in a toast.

### Text link (`.text-link`)
Inline links in running text: Barlow 600, ink, underlined (4px offset); the underline drops on hover. Works on kraft and on a board. Stand-alone links that sit in a row of controls get `min-h-11` for the touch target.

### Account pages (`AuthLayout`, `ProfileSection`)
- **Sign-in, sign-up and password pages** (`AuthLayout`): the full storefront header and footer (no aisle row), so nobody feels they left the market. One 28rem column: the page title as a sign (`text-4xl`, `text-5xl` from md), an optional one-sentence intro in kraft-ink, the form on one board, then the links to neighbouring pages under the board ("New here? Create an account"). The primary button spans the board.
- **Profile** (`Profile/Edit`): storefront shell, a sign title, then one `ProfileSection` per task (details, password, delete). Each section has a sign heading (`text-3xl`) and one line of context on kraft, and its form on a board; side by side from md (1/3 and 2/3), stacked on phones. Saves are confirmed with a success toast, not inline text. Deleting the account uses the ink danger button and a `Modal` that asks for the password.
- Copy is plain and specific: "Email me a reset link", "Type the password again", "Save details". Password fields carry the rule as a hint ("At least 8 characters."). Password-only forms include a hidden `autocomplete="username"` field so password managers pick the right account.

### Image upload (`ImageInput`)
A control for `Field`: the native file input with its button styled as a secondary button (Barlow 600, 2px ink border), next to a preview at the shape the image is shown in (96px square for logos, a 4:1 strip for banners). The preview shows the current image or the newly chosen one, or a Lucide ImageUp on a faint kraft fill when there is none. The hint states type, minimum size and maximum file size; the server checks all three and says which one failed.

### Long forms (seller application)
- One 42rem column on kraft: a sign title, one sentence of context, then one board per topic ("Your store", "Logo and banner", "How we reach you", "Pickup address"), each with a sign heading (`text-3xl`) and an optional one-line explanation in board-muted.
- Short related fields pair up from sm (barangay and city, province and region); everything else is full width.
- After a failed submit the page keeps its scroll, focus moves to the first invalid field, and one line above the button says "Some details need fixing. They’re marked in red above."
- Suggested values stay editable: the web address follows the name until the seller types their own.
- A decision from staff that needs action (a rejection reason) sits on a board with an 8px ink left rule, headed "What our team said", above the form and on the status page.

### Review screens (dashboards)
- **Status tabs** above a list: a row of links (h-11, Barlow 600) with the count in brackets; the current one has a 2px ink underline and `aria-current="page"`, the rest are board-muted. They scroll sideways on phones instead of wrapping, with no scrollbar: use `.tab-row scroll-cue` (`.tab-row` draws the grey baseline as an inset shadow, so the underline never overhangs the row and triggers scrollbars; `.scroll-cue` fades the right edge on phones so a cut-off tab reads as "more this way").
- **Queues** list the oldest first and say so under the table. Narrow columns don't wrap names, towns or dates; the first column keeps a 12rem minimum and the table scrolls sideways.
- **Navigation counts**: a sun tag with the number beside the item ("Stores 3"), with "waiting" for screen readers. Shown only when there is something waiting.
- **Decisions** sit in a quiet panel at the top of the item while one is possible: one sentence saying what each choice does, the yes action (sun) and the no action (secondary). Approving asks for confirmation in a `Modal` because it can't be undone from the dashboard; sending back opens a `Modal` with a required reason that the seller will read. Toasts confirm what happened and who was told.
- **History** is a plain list with a 2px board-line left rule: who, what, when (Manila time), and the reason in quotes.

### Borders
Use Tailwind's `border-2` / `border-b-2` for the 2px rule. There is no `board` border-width token: `border-board` is the board **colour**, and a width token with the same name made side borders (`border-b-board`) take the board colour.

### Ordered lists (reorder buttons)
Where order matters (categories now, product photos next), each row has a pair of 44px icon buttons, ArrowUp and ArrowDown, with screen-reader text naming the item ("Move Coffee up"). The first row's up and the last row's down are disabled, not hidden, so the pair keeps its place. No drag-and-drop: the buttons work by keyboard and touch, and the server renumbers the siblings 1..n on every move.

### Category tree (admin)
Top-level categories are bordered groups (icon, linked name, slug and blurb in muted text); their subcategories are divided rows indented to line up with the name, then an "Add a subcategory to …" link as the group's last row. Slugs hide below 640px for subcategories so names never wrap mid-address.

### Product photos (seller form)
An ordered grid (one column on phones, two from 640px) of bordered tiles: the square photo, a sun "Main photo" badge on the first, then a description field (alt text, optional, with an example) and a row of actions: ArrowLeft and ArrowRight icon buttons ("Move photo 2 earlier"), "Make main photo" with a Star, and "Remove" in price red pushed to the right. New photos are added with one secondary "Add photos" button (multiple files); at the limit the button gives way to a sentence saying so. Nothing saves until the form does; the server stores the list in the submitted order.

### Stock in seller lists
Sold out is an ink badge on its own. Low stock (5 or fewer) is a sun "Low" badge plus "3 left"; anything more is plain "12 left". Products without a photo show a dashed square with ImageOff. On phones the table scrolls sideways, so the name cell repeats status, price and stock under the name (`sm:hidden`).

### Draft or published
A fieldset of two bordered radio cards (`.radio`, ink): the chosen card gets a 2px ink border. The submit button names what will happen: "Save draft", "Publish product", "Save changes", or "Move to drafts".

### Staff decision notice (seller side)
When staff act on something a seller owns (an unpublished product now), the seller's edit page opens with a sun-tinted panel (`border-l-4 border-sun bg-sun/20`): a semibold line saying who did what and when ("Our team unpublished this Dec 13, 2026"), the reason exactly as staff wrote it, then one muted line on what happens next. In lists, a sun badge ("Unpublished by staff") sits beside the status badge. Staff write the reason in a modal (at least 20 characters) and the button that confirms it is the danger variant.

### Dashboard tables on phones
The first text column repeats the other columns (status, price, stock, store) as one small line under the name, and the row's main action (like "Unpublish") as a small button, both `sm:hidden`. Mark the columns that line repeats `phoneHidden` in the `DataTable` columns, so they drop out below 640px and the table fits without scrolling sideways. A column the line doesn't repeat stays, and the table scrolls sideways as before. Thumbnails keep their 48px size (`min-w-12`).

### Store fields (`StoreFields`)
The store's details in four sections (the store, logo and banner, how we reach you, pickup address), shared by the seller application and the seller dashboard's store profile. It follows the register: boards with sign headings in the storefront, quiet panels with Barlow 600 headings in the dashboard. The web address is editable only before the store opens; afterwards it shows as text with the reason it stays the same.

### Setup checklist (seller dashboard)
A quiet panel list: each row is a link (min-h-14) with a Lucide Circle (to do, board-muted) or CircleCheck (done, tarp) and the task as a short imperative ("Set your shipping fee"). Done rows go board-muted with a line-through and drop their arrow; screen readers hear "(done)" or "(to do)". The heading counts what's left ("Finish setting up · 2 left") and says so when nothing is.

### Page meta (`PageMeta`)
Every storefront page renders its title and search/sharing tags through `PageMeta`, from a `meta` prop built on the server by `App\Support\PageMeta`, so they're in the SSR head. The description is plain and specific (whitespace collapsed, about 160 characters): the product's own description, the aisle's blurb, or the store's tagline, stall and town; never a generic line. Canonical URLs drop filters and sort and keep only `?page=N` past page 1. Search results carry `noindex, follow`. Open Graph: `og:type` is `product` (with price in PHP and availability) or `profile` for stores; the image is the main product photo or the store's banner (logo as fallback). Pages without a picture of their own (home, browse, stalls, legal, a product with no photo) share the 1200×630 sign on kraft (`resources/images/brand/generated/gooditems-social.png`, a Vite input so `PageMeta::defaultImage()` gets its hashed absolute URL), with `og:image:width`/`height`. `twitter:image` repeats the image, and the card is always `summary_large_image`.

### Checkout
- **One page, three numbered boards** (Deliver to, Your order by stall, Payment) and the Total board with **Place order** (sticky beside them from 1024px, last on phones). No multi-step wizard: everything that's agreed to is on screen at once.
- **Deliver to:** saved addresses as radio cards (selected: ink border plus an inset ink ring; others: the board line). The default is preselected. "New address" opens the address form, which comes back to checkout once saved.
- **By stall:** compact lines (48px photo, name, quantity × price, line total), then the stall's shipping and **"Pay when this parcel arrives"** with that parcel's amount. Cash on Delivery means one payment per parcel, and the page says so in numbers, never "pay once".
- **When something changed** between review and placing (price, shipping, stock, availability), nothing is placed: the page reloads with the new review and a red-edged alert at the top ("Your order wasn't placed." plus what changed), and focus moves to it. Items that can't be bought block the button, with a link back to the basket.
- **Placing** shows the overlay ("Placing your order…", the 200ms rule) and runs the interaction-only human check.

### Order pages and order emails
- **Confirmation** is the order page with a thank-you board on top (awning edge, "Your order is placed", the number, where the email went, what happens next). Focus moves to its heading. It shows once, right after placing; reloads show the plain order page.
- **Order page:** one board per stall's parcel (store name linking to the store, parcel number, stall, status badge), its lines (a product links only while it's still for sale; the copy keeps the name and price paid), shipping, and the parcel's amount: "Pay when this parcel arrives", "Paid on delivery" once delivered, "Not charged" if cancelled. Beside it: "Delivering to" (the address copy) and the Total.
- **Parcel progress** (shopper side): under each parcel's header, a strip of four steps (Placed, Packed, Shipped, Delivered), each a 4px top rule (tarp once reached, board line before) over the label and a short Manila date, "—" while not yet. A cancelled parcel shows only the steps it reached, then Cancelled on a muted rule, followed by "The stall couldn’t send this parcel. You weren’t charged." and the stall's reason in quotes. Once shipped: "With {courier} · Tracking number {number}", the number never wrapping.
- **Parcel emails** go to the shopper when a parcel ships (courier, tracking number, the cash to have ready), is delivered (who to contact if it didn't arrive) or is cancelled (the stall's reason, nothing charged, and whether the rest is still coming). Packing has no email; the page shows it.
- **Stall-order status badges** (`resources/js/orderStatus.ts`): Waiting for the stall (sun), Being packed and On the way (tarp), Delivered (ink), Cancelled (neutral). The words carry the meaning; the colour only groups them.
- **Order history:** one linked board per order, newest first: number, total, date and item count, then each stall with its badge.
- **Emails:** the shopper's lists each stall's items, shipping and "pay ₱X on delivery", the total and the address. Each stall's says what to pack (with SKUs), where to ship (full address and mobile) and what the courier collects.

### Seller orders (fulfilment)
- **Status flow** (`SubOrderStatus`): New → Packing → On the way → Delivered, one step at a time; Cancelled only before it ships. Sellers see the short words (New, Packing); shoppers see "Waiting for the stall" and "Being packed". Badge tones are the same as on the shopper's order page.
- **Order list** (`/vendor/orders`): status tabs (`.tab-row scroll-cue`) where New carries a sun count chip instead of the bracketed number, search by order number or name, then a table: Order (number, recipient and town), Placed, Status, Items, To collect. On phones the line under the number carries status, date and item count. Cancelled rows show a dash, not an amount.
- **Order page:** the next step first, in one bordered panel with a "Next: …" heading and one primary button (Start packing, Mark as shipped, Mark as delivered). Shipping is an inline form (courier with suggestions through a `datalist`, tracking number); delivering is confirmed in a dialog that states the amount collected; "Cancel order" is a secondary button that opens a dialog asking for the reason the shopper reads. Below: what to pack (photo, name, SKU, price, a large "× 2"), the totals ending in "Courier collects", and an aside with Ship to (tap-to-call phone), Courier and History.
- **History** is a plain list with a left rule: each step's label and Manila time. No icons or progress bar; the words carry it.
- **Refused moves** (two tabs, a stale page) show one red line above the panel: "This order is already “Packing”. Reload to see what changed."

### Staff orders (read-only)
- **Order list** (`/admin/orders`): one row per checkout, not per parcel, because staff answer questions about an order as the shopper sees it. Tabs show orders with a parcel at that step, so one order can appear under two tabs; the note under the table says so. Search covers order and parcel numbers, shopper name and email, recipient and store. Rows: Order (number, shopper or "Deleted account", town), Placed, Parcels (each stall with its badge), Total. On phones the parcels move under the number as "Store · status".
- **Order page:** no buttons and no next step: staff look, stalls act. Each parcel is a bordered section headed by the store (linked to its admin page) and its badge, with courier and tracking, the stall's cancel reason quoted, the items with SKUs, the parcel's totals, and the same History list as the seller page. The aside holds Shopper (name and email, or "Deleted their account"), Delivering to and the order total. Status words are the shopper's ("Waiting for the stall"), since that is what a shopper will quote.

### Paying online (checkout and the order page)
- **Choice at checkout:** "3. Payment" is a radio-card fieldset, the same cards as the address picker: **Cash on Delivery** (default) and **Pay now: GCash, Maya or card**. When PayMongo isn't set up, the online card stays visible but disabled, with "Not available right now. Choose Cash on Delivery." Never hide the only alternative without saying why.
- **Wording follows the choice:** each stall's last line reads "Pay when this parcel arrives" for COD and "Parcel total" for online. The button becomes "Place order and pay" ("Opening payment…" while busy) and the note under it states the amount, that PayMongo's page comes next and how long the items are held.
- **Waiting for payment:** an online order that isn't confirmed shows a board above the order heading, and its parcels' badges say "Waiting for payment" (the stalls can't see it yet). Three states, one heading each:
  - *Confirming your payment…* (back from PayMongo): spinner icon (static with reduced motion), plain explanation, the page checks every 3 seconds for up to 2 minutes, announced politely. When it's confirmed, the board becomes the usual "Your order is placed" thank-you and focus moves to it.
  - *Not paid yet* / *Payment not finished*: the hold time in Manila time and **Pay now · ₱amount**. Once the time has run out: "The time to pay has run out…", no button.
  - *Not paid in time*: the order was cancelled and nothing was charged; link to shop again.
- Paid online orders say "Paid with GCash" or "Paid by card" (the method PayMongo reports) where COD orders say "Cash on Delivery", and parcels read "Paid online" instead of "Pay when this parcel arrives".
- **Refunds:** a parcel a stall cancels after it was paid online reads "The stall couldn’t send this parcel, so we’re refunding ₱amount to you", its money line says "Refunded", and the total's note adds "Refunded so far: ₱amount" (or "Refunded to GCash" once everything is). Sellers see "Refunded to the shopper"; staff see "Refunded". Parcels cancelled because the order expired say only "Cancelled because the order wasn’t paid in time": never quote the system's reason as if the stall wrote it.
- **Sellers and paid orders:** online orders reach the stall only once paid. Their list's Total column notes "Paid online" or "Cash on delivery" under the amount, and the delivery confirmation doesn't mention collecting money.

### Commission (admin settings and seller orders)
- **Rates are percents in a short field with a "%" after it** (`max-w-40`, `inputmode="decimal"`, tabular figures). Hints say the range ("0 to 50, like 10 or 7.5") and that a change applies to new orders only; the parcel keeps the rate it was placed at.
- **Admin Settings** (`/admin/settings`, admins only) is one bordered section per setting with its own Save button, then "Stores with their own rate" and a short change history. A store's own rate sits on its admin page under "Commission"; blank means the platform rate, and the line above the field says what new orders pay.
- **Seller order page:** under the money lines, "Commission (10%)" in muted text with a minus sign, then **You earn** in bold. Cancelled parcels show neither.

### Seller earnings and payout account
- **One balance, said plainly.** The first figure reads "Available to pay out", or "You owe Gooditems" in price red when Cash on Delivery commission is more than online earnings. Beside it: "Pending delivery" and "Paid out". Under it, two short lines (card icon, cash icon) explain how online and Cash on Delivery money works, with the running amounts; no jargon like "ledger" or "net".
- **Parcel by parcel:** status tabs (`.tab-row scroll-cue`: All, Available, Pending, Cash on delivery) over a `DataTable`. Each row has a state badge: Available (tarp), Pending delivery (sun), Commission owed (ink), On its way (neutral). On phones the Paid, Sale and Commission columns hide and repeat on the line under the order number.
- **Payout account:** bank or GCash as radio cards, then the fields for that choice. The saved number never comes back to the page: it shows as "BDO •••• 4567", and changing the account means typing the whole number again. A lock line says it's stored encrypted and who can see it.
- **Seller order page (Cash on Delivery):** under "You earn", one muted line: the stall keeps the cash and the commission comes off its online earnings once delivered.

### Payouts (seller request, admin queue)
- **Seller:** a "Payouts" section on the earnings page. When a payout can be requested, it shows one amount field ("₱" before it, filled with the balance) and **Request payout**. When it can't, one plain line says why: a payout is already with the team, no account yet, or under the ₱500 minimum. Below it, past payouts are listed with a badge (Requested in sun, Paid in tarp, Declined in ink), the masked account, dates, the reference, or "Not sent:" and the reason.
- **Admin queue** (`/admin/payouts`, admins only, with a sun count in the sidebar): tabs To send, Paid and Declined. To send lists the oldest first.
- **Admin payout page:** "Send" shows the amount large and the full account number spaced for reading out ("0918 987 6543"), shown in full only while the payout still has to be sent. Under it: the reference field with **Mark as paid**, and **Decline**, which opens a dialog asking for a reason the seller reads. Once decided, the page shows who decided it, when, and the reference or the reason.

### Settlements (what a store owes)
- **Seller:** when the balance is below zero, a "Paying what you owe" box sits under the balance with a 2px ink border (the one heavy-bordered block on the page, because it asks for action). It states the amount, then Gooditems' GCash and bank details as two tinted tiles (icon, number large in tabular figures, account name muted), then "email the amount and the reference to {sellers email}". With no details set, it says to write to that address instead. Under Payouts, "What you’ve paid us" lists settlements: amount, a Received (tarp) or Doesn’t count (ink, amount struck through) badge, method, date and reference, and "Corrected:" with the reason on a voided one. Staff names never reach the seller.
- **Admin store page** (`StoreSettlements`, admins only, anchor `#money-owed`): "Money owed" states what the store owes, or its balance. While it owes: a "Record money received" form (amount, sent by, reference, date received defaulting to Manila's today, optional staff note) with "Up to ₱X" under the button. Below, settlements with Counted or Voided badges and a small **Void** button that opens a dialog asking for a reason the seller reads.
- **Admin payouts:** two more tabs after Declined: **Owed to us** (stores below zero, largest first, linking to `#money-owed`) and **Settlements** (every settlement; voided ones struck through with a badge).
- **Admin settings:** "Where stores pay what they owe": GCash (number, name) and bank (bank, name, number) as two fieldsets; a way left blank is hidden from sellers.

### Taking Cash on Delivery (stall setting and labels)
- **Seller:** a "Payment" board in Store profile, between Shipping fee and the store details: "Shoppers can always pay for your items online", then the **Accept Cash on Delivery** `Switch` with the trade-off as its hint (shoppers prefer cash; a refused parcel costs shipping both ways; orders already placed stay as they are). If it's on but the stall is over the owing limit, a line under it starts "Off for now:" in `price` and links to Earnings.
- **Shopper:** one line in the facts list near the price on product pages (after shipping), and in the store page's details: a Lucide Banknote with "Cash on Delivery available, or pay online" (product) / "Cash on Delivery available" (store), or a CreditCard with "Online payment only: GCash, Maya or card" / "Online payment only". The label never says why; the stall's choice and the owing limit read the same. The basket's per-stall note and checkout use the same neutral wording.
- **Admin:** "Takes Cash on Delivery: Yes" or "No, the seller turned it off" under Money owed on the store page.

### Cash on Delivery limit (`CodLimitMeter`)
- **Seller:** a thin bar (track `board-line`, fill `ink`, `price` once at the limit) with a sentence under it that carries the numbers ("You owe ₱235.90 of the ₱2,000.00 a stall may owe…"), so colour is never the only cue. It has `role="meter"` with a spoken value. At the limit, a `price` line with a Lucide Ban icon reads "Cash on Delivery is off for your stall", and the sentence says it comes back on its own once paid below the limit. It sits under the dashboard's earnings figures and inside the earnings page's "Paying what you owe" box, only while the stall owes.
- **Shopper, basket:** under the owing stall's group, a dashed-rule line with a card icon: "Cash on Delivery isn’t available for this stall’s items right now. You can pay for them online at checkout." Other stalls show nothing.
- **Shopper, checkout:** Online is chosen to start with. The Cash on Delivery card is disabled, muted, and names the stalls ("Not available for Habi Lane’s items right now. Pay online, or remove them from your basket…", with a link). If online payment is off too, Place order is disabled and the line says so.
- **Admin:** under "Money owed" on the store page, one line: "Cash on Delivery is off for its items" in `price`, or the amount it turns off at. The limit itself is a ₱ field in Settings.

### Stars (`StarRating`, `StarRatingInput`)
- **Showing a rating:** `StarRating` draws five Lucide stars with an ink outline; the sun fill covers the exact share of the row (4.6 fills 92%), so averages never round up to a full star. It's one image to screen readers ("Rated 4.6 out of 5"). `sm` (16px) in lists, `md` (20px) beside a review.
- **Choosing a rating:** `StarRatingInput` is a fieldset of five native radios (arrow keys move between them) in 44px targets, each labelled "4 stars, Very good" for screen readers. Hover previews the fill; the chosen word shows beside the row ("4 of 5: Very good"). Unchosen stars are board-filled, not empty outlines on kraft. Errors sit under the row like a `Field` error, and focus on error goes to the first radio, never the fieldset.
- Never show "0 stars": a product with no reviews shows no stars at all.

### Ratings for shoppers
- **Product boards:** once rated, a line under the name: small stars, then "4.3 (4)" (the count muted). Screen readers hear "Rated 4.3 out of 5, 4 ratings". Unrated products show no line.
- **Product page:** under the name, a link to `#reviews` with stars, the average and "4 ratings" (server-rendered). Below the stall card, "What shoppers say": a board with the large average, stars, count and a 5-to-1 breakdown (2px ink bars with a sun fill and the count), plus "Only shoppers whose parcel was delivered can rate." Beside it the reviews, newest first, each on its own board: stars and date, "Ana R. · Bought Dec 2026", the text, and the stall's reply indented behind a 4px tarp rule. The reviews load right after the page (`<Deferred>`, two skeleton boards); "Show more reviews" loads 10 more. With no ratings the section is one sentence explaining that ratings come from delivered orders.
- **Store page:** stars, the average and "from 23 ratings across its products" under the tagline. The store's rating is every visible review across its products, not an average of averages.
- **Names:** first name and last initial ("Ana R."); a deleted account shows "A former shopper".

### Seller reviews (`/vendor/reviews`)
- Tabs "All" and "Waiting for a reply" (sun count, also on the sidebar item). One bordered list: product (linked while on sale) and order number, stars with name and date, the text or "Stars only, no words.", then "Your reply" behind the tarp rule, or a secondary "Reply" button.
- "Reply" opens one inline form at a time (focus moves into it): a text box with a hint that the reply is public, emailed and final, then "Post reply" and "Cancel". Errors focus the box. Hidden reviews don't appear. Empty state: "No reviews yet" explaining that ratings start once parcels are delivered.

### Charts (`SalesChart`)
- Dashboards only, product register. No chart library: columns are flex children sized in percent of a "nice" top (1, 2 or 5 × a power of ten), at most 24px wide with a 2px gap, square-cornered like everything else, in the one data colour `chart` (#2F64A8: tarp lightened into the chart lightness band, 3:1+ on board; checked with the dataviz validator). One series, so no legend.
- Three recessive 1px gridlines (`board-line`, the baseline `ink`), compact y labels (₱5K) and three x labels (first, middle, last). Hover dims the other columns and shows a bordered readout beside the column (amount first, then the day and orders), opening away from the nearer edge.
- Nothing depends on the pointer: a screen-reader summary (total and highest day) and a "Show as a table" disclosure with every day. An all-zero period says "No sales in this period." Up to 31 days draws a column per day; 90 days, per week.

### Staff overview (`/admin`)
- "Waiting for you" first: one row per queue with a sun count (store applications; payout requests with their total, admins only), or "Nothing waiting".
- Then the period: a heading with the dates ("Manila time"), and tabs Last 7 days, Last 30 days (default), Last 90 days, This month. Figures sit in a bordered grid of tiles (label, large figure, then a comparison line in muted text with an ink arrow: "12% more than the previous 30 days", "Down from 3 in …", "None in … either"). No green/red: arrows and words carry the direction. Money tiles take one column on phones; moderation counts take two.
- Admins see Sales (items on released orders, cancelled parcels left out), Orders, Average order, Commission earned, New accounts and the chart. Moderators get only the moderation tiles (1–2 star reviews, reviews hidden, products unpublished, stores suspended); the server sends them no money at all.

### Store standing (suspend and reinstate)
- On the admin store page, an approved store has an "Open on the market" panel with a secondary "Suspend this store" button; a suspended one has a "Suspended" panel (ink left rule) with the date, the reason sent and a primary "Reinstate". Suspend opens a dialog with a required reason (20–1,000 characters, the seller reads it) and a danger button; Reinstate takes an optional note that only staff see.
- A suspended seller keeps only Orders: the seller sidebar shows that one item, the logo links there, and every seller page opens with a plain notice ("Your store is suspended … You can still pack, ship or cancel the orders below. Why it was suspended"). The account menu says "Seller orders" instead of "Seller dashboard", and the application page shows the team's reason under "What our team said".

### Moderation log (`/admin/log`)
- One read-only list, newest first: the time on the left (a column from 640px), then "**Paolo Santos** suspended the store: **Habi Lane**", with the reason underneath in muted text. Subjects staff can open are links. A deleted staff member reads "A former staff member"; a deleted subject "Something since deleted".
- Tabs (Everything, Stores, Products, Reviews, and Money for admins) plus a "Staff member" select that applies at once. Moderators never receive money entries, on this page or in a store's history.

### Accounts (`/admin/users`, admins only)
- List: tabs Everyone, Staff, Sellers, Suspended with counts, a "Name or email" search, and a table (account with email and an ink "Suspended" badge; role badge, tarp for staff; store with its status; joined). On phones the role, store and join date move to a line under the email.
- Account page: role and suspended badges, the facts (email and whether it's confirmed, orders placed, store link), then a "Role" form (select plus a secondary Save, disabled until it changes) and an "Account access" panel with a secondary "Suspend this account". A suspended account shows the "Suspended" panel (ink left rule, date, reason, primary Reinstate) and says that reinstating doesn't reopen its store. History at the bottom.
- Rules are said, not hidden: on your own account a note says another admin has to change it; the last active admin's page says they stay an admin. Suspending signs the person out everywhere; their login then shows "This account is suspended. We emailed you the reason; reply to that email if you think it's a mistake."

### Shipping defaults (`/admin/settings`)
- A second bordered form under Commission: "Suggested fee (optional)" and "Maximum fee", both with the ₱ prefix box, and a muted count of stores already above the maximum. On the seller's store profile, an unset fee field arrives filled with the suggestion and its hint says so; every fee hint states the current maximum.

### Staff reviews (`/admin/reviews`)
- For moderators and admins. A short intro on what to hide (abuse, personal details, spam, not about the product), tabs "Showing", "1–2 stars" (where problems surface first) and "Hidden" with counts, and a search over the words, product and store.
- The same bordered list as the seller page, with a secondary "Hide" button per review (its accessible name includes the author and product). Hiding opens a dialog that says what happens (leaves the page and the rating; the author still sees it with the reason; can't be undone here), a reason written for the shopper (10–500 characters), and a danger "Hide review". Errors focus the reason. Hidden reviews show a sun notice: "Hidden by {staff}, {date}: {reason}". No email goes out.

### Rating something you bought
- **Where:** each delivered item on the shopper's order page gets a small "Rate it" link with a star (44px tall), which becomes "You rated it ★★★★☆" once done. `/account/reviews` lists "Waiting for your rating" (one secondary "Rate it" button per item) above "What you’ve written"; with neither, an `EmptyState` points to the orders.
- **Form:** one board headed by the item (photo, name, "From {stall}, delivered {date}"), then the stars (required), an optional text box with a hint on what helps other shoppers and that the first name and last initial show, a characters-left count only in the last 200, the always-visible human check, the plain note "Ratings can’t be changed once posted. The stall can reply once.", and "Post your rating". Success returns to the order with a toast.
- **Hidden by staff:** the author still sees their review, with a sun notice "Hidden by our team: {reason} Only you can see it."

### Address book and address fields
- **`AddressFields`** (shared by the address book and checkout): recipient and mobile number side by side from 640px, then street, then barangay, city, province, region (a select of the 18 regions, prompting "Choose a region"), postal code and an optional label, then "Use as my default address". Autocomplete tokens on every field, `type="tel"` for the mobile number. Hints carry the examples ("Like 0917 123 4567"), never placeholders that look like filled-in values.
- **Phone numbers** are accepted however people write them (+63, spaces, dashes, brackets) and stored as 09XXXXXXXXX; shown as "0917 123 4567".
- **Address board:** the label (or the recipient's name) as the sign, a sun "Default" badge, then recipient, phone and the address as lines with the region muted. Under a dashed rule: Edit, Make default (not on the default) and Delete (muted, right). Delete asks first, and says past orders keep their copy.
- **The first address** is the default automatically (the form says so instead of showing the checkbox). Deleting the default passes it to the next address.

### Basket page
- **Layout:** "Your basket" sign, then one line with the item count, stall count and the total with shipping (phones see the total without scrolling). Stall boards on the left, the "Total" board on the right from 1024px (sticky), below them on smaller screens.
- **Stall board:** ink strip with "Stall N", the store name (links to the stall) and "Ships from" (from 640px). One row per item: 64/80px thumbnail, name (links to the product), "₱X each", then the stepper, Remove and the line total. On phones the stepper, an icon-only Remove (label kept for screen readers) and the total take their own line under the name. The board ends with Items and "Shipping from {store}, one fee for the lot" (or Free).
- **Changing quantities:** the stepper sends after a 500ms pause, so quick taps are one request; while a line is updating, every stepper and Remove is disabled and that row has `aria-busy`. Errors show in red under their own line and the stepper goes back to what the basket holds. After a removal, focus moves to the page heading and the removal is announced.
- **Lines that can't be bought** (sold out, no longer available): faded thumbnail, an ink tag with the reason, Remove (with its label, on phones too) and no stepper. They're left out of every total, and an info notice above the boards says so. Quantities lowered to the stock left get their own info notice.
- **Empty:** the EmptyState stall, "Your basket is empty", with "Browse the stalls".
- **Signing in with a guest basket:** it merges into the account basket (quantities add up, capped at stock). A seller's own products are taken out, with an info toast: "We took 2 items out of your basket: they’re from your own stall."
- **Checkout:** until chunk 5, a clock note on the total board ("Checkout opens soon … Nothing is added to this total.") and "Keep shopping".

### Browse and search (`Storefront/Browse`)
One page for all products, an aisle, a subcategory and search results (`/products?q=`). A breadcrumb on category pages ending in the current page (semibold, `aria-current`); the heading is a large sign: the category name, "All products", or "Results for “mug”"; under it the blurb and a semibold count ("5 products", announced politely). Subcategories are a row of 44px chips (2px ink border; the current one ink-filled with `aria-current`), starting with "All {aisle}"; switching keeps the other filters. Filters (sort, price range in pesos, in stock only) sit on a board in a 16rem sidebar from 1024px; below that they fold behind a "Filter and sort" button (`aria-expanded`) that shows an ink "On" tag while a filter is active. Filters apply on "Show results", live in the URL (only non-defaults), and anything malformed is ignored rather than shown as an error. Results use the product board grid (2 columns, 3 from 768px) under a screen-reader-only "Products" h2 (keeps the heading outline h1 → h2 → h3), no reveal motion, and `Pagination` of 24. Headings use `text-balance`. No results: `EmptyState` that names the query and suggests what to change, with "Clear filters" when filters are on.

### Product page (`Storefront/Product`)
A breadcrumb (Home › aisle › subcategory, kraft-ink, small), then two columns from 768px (so the price and buy area share the first screen with the photo on tablets): the photo on a board with thumbnail buttons under it (2px ink border on the one shown, `aria-pressed`), and the price tag: the stall sign (ink, sun "Stall 7") linking to the store, the name as a large balanced sign, then **one board** holding the price in price red Barlow Condensed 4xl, the compare-at price crossed out after it ("Was" for screen readers), the stock state, and the quantity. Price red sits on the board, never straight on kraft: on kraft it measures 2.8:1 and fails even as large text; the store's facts follow as an icon list (shipping per order, where it ships from, checked by us), then "About it", then a "Sold by" stall card. Related products ("More from this aisle") use the standard product board grid; they're a deferred prop, so the page arrives without them and shows four `ProductBoardSkeleton`s in their place (see Loading & feedback). A seller looking at their own product gets the tarp-soft note "This is your product" with an edit link in place of the buy area. Photos without a description use the product name as alt text.

- **Buy area** (on the price tag): quantity stepper and a primary "Add to basket" button (basket icon, min-w-48 so "Added" and "Adding…" never shift it). The stepper's max is stock minus what's already in the basket, and a line under it says "You have 2 in your basket. View basket". Instead of the button: "Not taking orders yet" when the stall has no shipping fee, "None left right now" when sold out, and "All 3 are in your basket" when the basket holds every one. A capped add says so in an info toast ("Only 3 left, so your basket has 3"); refusals show in red under the button.
### Quantity (`QuantityInput`)
A 2px ink stepper: − and + as 44px buttons, the number between them (typing works, clamped to 1..stock). Disabled when sold out. Until the basket exists (chunk 4) it sits above a plain "Ordering opens soon" line, not a button that can't work.

### Store page (`Storefront/Store`)
One board: the banner (4:1, ink rule under it) or a small awning when there's none; then the logo, the stall number as an ink sign with sun text, the name as a large sign, the tagline, and a row of facts with Lucide icons (ships from, checked by us, shipping per order via `Price`). Products follow under "On the boards", with `EmptyState` until there are some. The owner sees a tarp-soft note above it ("This is your store page, as shoppers see it.") with a link to edit. Only the town and province of the address are ever public.

### Money input
Pesos are typed into a text field (`inputmode="decimal"`) behind a fixed ₱ prefix cell; the server parses the string to integer centavos (`App\Support\Money`), never through floats, and accepts "120", "120.50" or "₱1,000.00".

### Human check (`Turnstile`)
Cloudflare Turnstile in managed mode, on the server through the `App\Rules\Turnstile` rule on a `turnstile_token` field (fails closed: no token, a rejected token or an unreachable Cloudflare all block the request).
- **Customer-facing forms** (login, sign-up, later checkout): `appearance="interaction-only"`. Invisible unless Cloudflare needs a click, so it costs no conversions; while hidden it takes no room in the form.
- **High-abuse endpoints** (password reset links, later promo code checks and review submissions): `appearance="always"`. The widget sits full board width, light theme, directly above the submit button.
- Pages call `whenReady()` before submitting (the button shows its loading state while it waits) and `reset()` after a failed submit, because each token works once. Errors use the `Field` error style under the widget. If the script can't load, the widget says so in a plain sentence.
- Local and test environments use Cloudflare's dummy keys (`.env.example`); the suite runs with the check off.

### Focus
The global `:focus-visible` style is a 3px (`outline-focus`) ink outline with a 2px offset. Inside any `.on-tarp` or `.on-ink` region it is a sun outline. Never remove focus styles without moving the ring to a wrapper.

## Do's and Don'ts

### Do:
- **Do** store money as integer centavos and render it only through `Price` (`₱1,299.00`).
- **Do** show only real stores, products and counts. Local demo content lives in the seeders; never present fictional stores, products, counts or ratings to shoppers. When a section has nothing yet, show its empty state.
- **Do** give every listing section an `EmptyState` that looks like part of the market, never a blank gap or a grey "No results".
- **Do** give every store its stall number, and show "Checked by Gooditems" only for approved stores.
- **Do** use only the contrast pairs listed under Colors, and keep price red and board-muted text on board, never on kraft.
- **Do** put `.on-tarp` on every tarp region so focus rings switch to sun.
- **Do** use Lucide icons, `aria-hidden`, next to visible or sr-only text.
- **Do** set image dimensions and lazy-load below the fold. Only the first-viewport image may be `eager`.
- **Do** keep dashboards in the product register: same tokens, Barlow UI, dense, no awning, scallops or sign-scale headlines.

### Don't:
- No purple/indigo gradients, glassmorphism or glowing blobs.
- No default Inter/Roboto-everywhere typography.
- No emoji as icons; use Lucide consistently.
- No cards inside cards, no shadows on everything, no rounded-2xl on every element.
- No generic copy ("Discover amazing products"); write specific, plain copy.
- No fake stock photos of people.
- No decorative motion on dashboards; motion only for feedback.
- **Don't** round corners or add a resting shadow to a board. `lift` is for hover, focus-within and open menus only.
- **Don't** use sun as a background for anything that is not the primary action, a badge or a selection.
- **Don't** add flash-sale banners, countdowns, coupon strips or orange marketplace styling.
- **Don't** set paragraphs or form labels in condensed uppercase.
- **Don't** put eyebrow or kicker labels above headings.
- **Don't** show sold-out or disabled goods by fading the whole board. Use a tag and a muted price.

## Status

Chunk 0 is complete: tokens, the storefront and dashboard layouts, the core components and every account page (sign-in, sign-up, password reset, email confirmation, password confirmation, profile) follow this system. See the components in both registers at `/dev/components` (local only; `?register=product` for dashboards). The Breeze layouts and components are deleted.

The vendor side of `DashboardLayout` (its navigation and the "Seller dashboard" account link) arrives with stores in chunk 1.
