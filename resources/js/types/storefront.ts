/*
 * Storefront props. These mirror the arrays HomeController and
 * HandleInertiaRequests send (today from App\Support\StorefrontDemoData,
 * from API Resources once chunk 3 ships). Money is integer centavos.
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
    featuredProducts: StorefrontProduct[];
    featuredStores: StorefrontStore[];
    exampleBasket: ExampleBasket | null;
}
