import { Config } from 'ziggy-js';
import type { StorefrontCategory } from './storefront';

/** The signed-in user, as shared by HandleInertiaRequests::auth(). */
export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    /** Display only ("Customer", "Moderator", "Admin"). Never branch on it; use `auth.can`. */
    role_label: string;
}

/** Abilities from Gates. Pages show or hide things with these, never with roles. */
export interface Abilities {
    accessAdmin: boolean;
    managePlatform: boolean;
    reviewStores: boolean;
    /** Staff: every order, read-only. */
    viewOrders: boolean;
    /** Owns an approved store: the seller dashboard is open. */
    accessVendor: boolean;
    /** Approved store, or a suspended one finishing its placed orders. */
    fulfilOrders: boolean;
}

export type StoreStatus = 'pending' | 'approved' | 'rejected' | 'suspended';

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    /** config('app.name'), from APP_NAME. Use it for every visible mention of the name. */
    appName: string;
    /** The demo site notice (DEMO_MODE), or null when it's off. */
    demoBanner: string | null;
    /** Online methods offered at checkout (PAYMONGO_METHODS): labels, and "GCash, Maya or card". */
    onlinePayment: { labels: string[]; summary: string };
    /** Who runs the market (config/gooditems.php). */
    contact: import('./legal').Contact;
    /** The footer's © year (Manila) and the designer credit (null when CREDIT_NAME is empty). */
    footer: {
        year: number;
        credit: { name: string; url: string | null } | null;
    };
    auth: {
        user: User | null;
        /** The signed-in user's own store, if they have applied. */
        store: { name: string; status: StoreStatus } | null;
        can: Abilities;
    };
    /** Cloudflare Turnstile site key; null when the check is switched off. */
    turnstile: { siteKey: string | null };
    /** Dashboard navigation counts; only inside /admin for staff. */
    adminCounts: {
        pendingStores: number;
        pendingPayouts: number;
        escalatedProblems: number;
    } | null;
    /** Seller navigation counts; only inside /vendor. */
    vendorCounts: {
        newOrders: number;
        openProblems: number;
        unrepliedReviews: number;
    } | null;
    /** Header basket count: total items. */
    basket: { count: number };
    navCategories: StorefrontCategory[];
    ziggy: Config & { location: string };
};

/**
 * A page of results as Laravel's LengthAwarePaginator serialises it
 * (`$query->paginate()->through(fn ($m) => [...])`). Feeds <Pagination>.
 */
export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: { url: string | null; label: string; active: boolean }[];
}

/** A one-time message, flashed from the server with Inertia::flash('toast', [...]). */
export interface Toast {
    type: 'success' | 'info' | 'error';
    message: string;
}
