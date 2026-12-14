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

export interface StorefrontProduct {
    slug: string;
    name: string;
    price_cents: number;
    stock: number;
    image_url: string | null;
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
    product: {
        slug: string;
        name: string;
        description: string | null;
        price_cents: number;
        compare_at_cents: number | null;
        stock: number;
        category_icon: CategoryIcon | null;
        images: { url: string; alt: string }[];
        trail: { name: string; slug: string }[];
        store: {
            slug: string;
            name: string;
            stall: number;
            town: string;
            logo_url: string | null;
            shipping_fee_cents: number | null;
        };
    };
    /** Deferred: undefined until it loads after the page. */
    related?: StorefrontProduct[];
    /** Whether to hold space for related products (the product has a category). */
    hasRelated: boolean;
    can: { edit: boolean };
    /** Only for the product's own seller. */
    editUrl: string | null;
}

export interface BrowseFilters {
    q: string;
    min: string | null;
    max: string | null;
    in_stock: boolean;
    sort: 'newest' | 'price_asc' | 'price_desc';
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
}
