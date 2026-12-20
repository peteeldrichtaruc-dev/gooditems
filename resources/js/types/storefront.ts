import type { AddressCard } from './account';
/*
 * Storefront props. These mirror what the storefront controllers send
 * (StorefrontProductResource, StorefrontStoreResource and HandleInertiaRequests).
 * Money is integer centavos.
 */

/** Icon keys the storefront knows how to draw (see Components/categoryIcons.ts). */
export type CategoryIcon =
    'coffee' | 'kitchen' | 'bag' | 'bath' | 'lamp' | 'snack';

export interface StorefrontCategory {
    slug: string;
    name: string;
    blurb: string | null;
    icon: CategoryIcon | null;
}

export interface StallRef {
    slug: string;
    name: string;
    stall: number;
}

/** An average and how many ratings; null with none (never "0 stars"). */
export interface RatingSummary {
    average: number;
    count: number;
}

/** A shopper's review as other shoppers see it. */
export interface PublicReview {
    id: number;
    rating: number;
    body: string | null;
    /** "Ana R." or "A former shopper" */
    author: string;
    created_at: string;
    /** Month and year the order was placed */
    bought_at: string;
    reply: string | null;
    replied_at: string | null;
}

export interface StorefrontProduct {
    slug: string;
    name: string;
    price_cents: number;
    stock: number;
    image_url: string | null;
    /** WebP copies for <img srcset>; null until they're made. */
    image_srcset: string | null;
    rating: RatingSummary | null;
    category_icon: CategoryIcon | null;
    store: StallRef;
}

export interface StorefrontStore extends StallRef {
    town: string;
    tagline: string;
}

export interface ExampleBasket {
    groups: {
        store: StallRef;
        items: { name: string; qty: number; price_cents: number }[];
        shipping_cents: number;
    }[];
}

export interface HomePageProps {
    meta: PageMeta;
    featuredCategories: StorefrontCategory[];
    featuredProducts: StorefrontProduct[];
    featuredStores: StorefrontStore[];
    exampleBasket: ExampleBasket | null;
}

export interface ProductPageProps {
    meta: PageMeta;
    reportDays: number;
    product: {
        slug: string;
        name: string;
        description: string | null;
        price_cents: number;
        compare_at_cents: number | null;
        stock: number;
        category_icon: CategoryIcon | null;
        images: {
            url: string;
            srcset: string | null;
            thumb_url: string;
            alt: string;
        }[];
        trail: { name: string; slug: string }[];
        store: {
            slug: string;
            name: string;
            stall: number;
            town: string;
            logo_url: string | null;
            shipping_fee_cents: number | null;
            /** Shoppers can pay this stall's items by Cash on Delivery (its choice and the owing limit). */
            cod: boolean;
        };
    };
    /** Deferred: undefined until it loads after the page. */
    related?: StorefrontProduct[];
    /** Whether to hold space for related products (the product has a category). */
    hasRelated: boolean;
    rating:
        | (RatingSummary & { breakdown: { stars: number; count: number }[] })
        | null;
    /** Deferred: the newest visible reviews (10, then more on request). */
    reviews?: PublicReview[];
    can: { edit: boolean; addToBasket: boolean };
    /** How many of this product are already in the shopper's basket. */
    inBasket: number;
    /** Only for the product's own seller. */
    editUrl: string | null;
}

export interface BrowseFilters {
    q: string;
    min: string | null;
    max: string | null;
    in_stock: boolean;
    sort: 'newest' | 'popular' | 'price_asc' | 'price_desc';
    /** Stall slugs. */
    stalls: string[];
}

export interface BrowsePageProps {
    meta: PageMeta;
    category: {
        name: string;
        slug: string;
        blurb: string | null;
        icon: CategoryIcon | null;
        parent: { name: string; slug: string } | null;
    } | null;
    aisle: {
        name: string;
        slug: string;
        children: { name: string; slug: string }[];
    } | null;
    filters: BrowseFilters;
    /** Stalls with a match in this view, before the stall filter. */
    stalls: { name: string; slug: string; count: number }[];
    products: import('@/types').Paginated<StorefrontProduct>;
}

/** Search and sharing tags, built by App\Support\PageMeta. */
export interface PageMeta {
    description: string;
    canonical: string;
    image: string | null;
    type: 'website' | 'product' | 'profile';
    robots: string | null;
    extra: Record<string, string>;
    /** schema.org JSON-LD, already escaped for a <script> tag. */
    json_ld: string | null;
}

export interface BasketLine {
    slug: string;
    name: string;
    image_url: string | null;
    category_icon: CategoryIcon | null;
    price_cents: number;
    quantity: number;
    stock: number;
    /** 0 when the line can't be bought now. */
    line_cents: number;
    /** Why it can't be bought now ("Sold out", "No longer available"), or null. */
    problem: string | null;
}

export interface BasketGroup {
    store: { slug: string; name: string; stall: number; town: string };
    items: BasketLine[];
    subtotal_cents: number;
    /** 0 when nothing in the group can be bought now. */
    shipping_cents: number;
    /** False while the stall owes Gooditems over the limit: its items can only be paid online. */
    cod: boolean;
}

export interface BasketPageProps {
    meta: PageMeta;
    groups: BasketGroup[];
    /** Quantities the server lowered to the stock left, in words. */
    notices: string[];
    totals: {
        items_cents: number;
        shipping_cents: number;
        total_cents: number;
        count: number;
    };
    /** Lines that can't be bought now. */
    problems: number;
    /** Stalls (with something to buy) whose items can't be paid by Cash on Delivery now. */
    cod_blocked: string[];
}

export interface CheckoutPageProps extends BasketPageProps {
    addresses: AddressCard[];
    /** What was reviewed; placing the order checks it again on the server. */
    fingerprint: string;
    /** PayMongo is set up, so "Pay now" can be chosen. */
    onlinePayments: boolean;
    /** Minutes an unpaid online order holds its items. */
    paymentWindow: number;
}

/** One stall on the Stalls page (StoreIndexController). */
export interface StallCard {
    slug: string;
    name: string;
    stall: number;
    tagline: string;
    town: string;
    logo_url: string | null;
    /** Published products on its boards. */
    products_count: number;
    rating: RatingSummary | null;
    /** Shoppers can pay its items by Cash on Delivery. */
    cod: boolean;
}

export interface StallsPageProps {
    meta: PageMeta;
    filters: { q: string; category: string };
    category: { name: string; slug: string } | null;
    stores: import('./index').Paginated<StallCard>;
    /** Any approved stall exists (tells "none yet" from "none match"). */
    hasStalls: boolean;
}
