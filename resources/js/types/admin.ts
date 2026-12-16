/*
 * Admin props (App\Http\Controllers\Admin\StoreController).
 */
import type { Paginated, StoreStatus } from '@/types';
import type { ParcelStep, SubOrderStatus } from '@/types/account';

export interface AdminStoreRow {
    id: number;
    name: string;
    tagline: string;
    town: string;
    owner: string;
    status: StoreStatus;
    status_label: string;
    stall_number: number | null;
    submitted_at: string | null;
    reviewed_at: string | null;
}

export interface AdminStoreIndexProps {
    status: StoreStatus;
    counts: Record<StoreStatus, number>;
    stores: Paginated<AdminStoreRow>;
}

export interface ModerationEntry {
    id: number;
    action: string;
    action_label: string;
    actor: string;
    reason: string | null;
    at: string;
}

export interface AdminStore {
    id: number;
    name: string;
    slug: string;
    tagline: string;
    description: string;
    logo_url: string | null;
    banner_url: string | null;
    contact_email: string | null;
    contact_phone: string | null;
    address: {
        street: string;
        barangay: string;
        city: string;
        province: string;
        region: string;
        postal_code: string;
    };
    status: StoreStatus;
    status_label: string;
    stall_number: number | null;
    rejection_reason: string | null;
    suspension_reason: string | null;
    suspended_at: string | null;
    submitted_at: string | null;
    reviewed_at: string | null;
    owner: { name: string; email: string; joined_at: string };
}

/** Dates and times in Manila, identical on the server render and in the browser. */
export const manilaDate = (iso: string | null, withTime = false) =>
    iso
        ? new Intl.DateTimeFormat('en-PH', {
              dateStyle: 'medium',
              ...(withTime ? { timeStyle: 'short' } : {}),
              timeZone: 'Asia/Manila',
          }).format(new Date(iso))
        : '—';

export interface AdminCategory {
    id: number;
    name: string;
    slug: string;
    blurb: string | null;
    icon: string | null;
    parent_id: number | null;
}

export interface AdminCategoryWithChildren extends AdminCategory {
    children: AdminCategory[];
}

/*
 * Admin orders (App\Http\Controllers\Admin\OrderController): read-only.
 */
export type AdminOrderTab =
    'all' | 'pending' | 'processing' | 'shipped' | 'delivered' | 'cancelled';

export interface AdminOrderRow {
    number: string;
    placed_at: string;
    /** Null once the shopper deleted their account. */
    shopper: string | null;
    recipient_name: string;
    city: string;
    total_cents: number;
    parcels: {
        number: string;
        store: string;
        status: SubOrderStatus;
        status_label: string;
    }[];
}

export interface AdminOrderIndexProps {
    filters: { q: string; status: AdminOrderTab };
    counts: Record<AdminOrderTab, number>;
    orders: Paginated<AdminOrderRow>;
}

export interface AdminParcel {
    number: string;
    status: SubOrderStatus;
    status_label: string;
    store: { id: number; name: string; stall: number | null };
    items_cents: number;
    shipping_cents: number;
    total_cents: number;
    courier: string | null;
    tracking_number: string | null;
    cancel_reason: string | null;
    timeline: ParcelStep[];
    items: {
        id: number;
        name: string;
        sku: string | null;
        unit_price_cents: number;
        quantity: number;
        line_cents: number;
        image_url: string | null;
    }[];
}

export interface AdminOrderDetail {
    number: string;
    placed_at: string;
    payment_label: string;
    paid_online: boolean;
    items_cents: number;
    shipping_cents: number;
    total_cents: number;
    shopper: { name: string; email: string } | null;
    delivery: {
        recipient_name: string;
        phone: string;
        lines: string[];
        region: string;
    };
    parcels: AdminParcel[];
}

export interface CommissionSettings {
    /** The platform rate as typed, like "10" or "7.5". */
    percent: string;
    /** "10%" */
    label: string;
    overrides: { id: number; name: string; label: string }[];
}

export interface SettingChange {
    id: number;
    actor: string;
    reason: string | null;
    at: string;
}

/** Admins only: what a store owes and the settlements against it. */
export interface StoreMoney {
    owed_cents: number;
    balance_cents: number;
    settled_cents: number;
    methods: Record<string, string>;
    limit_cents: number;
    /** The seller's own setting. */
    accepts_cod: boolean;
    /** At or over the limit: shoppers can't pay its items by Cash on Delivery. */
    cod_blocked: boolean;
    settlements: import('./vendor').SettlementRow[];
}

/** A store whose balance is below zero, on the payouts "Owed to us" tab. */
export interface OwingStore {
    id: number;
    name: string;
    owed_cents: number;
    settled_cents: number;
}

export interface StoreCommission {
    /** The store's own rate as typed, or "" for the platform rate. */
    override: string;
    /** What new orders pay: "8%". */
    effective: string;
    /** The platform rate: "10%". */
    platform: string;
}

export interface AdminPayoutRow {
    id: number;
    store: string;
    amount_cents: number;
    account: string;
    requested_at: string;
    decided_at: string | null;
}

export interface AdminPayout {
    id: number;
    status: 'requested' | 'paid' | 'declined';
    status_label: string;
    amount_cents: number;
    requested_at: string;
    decided_at: string | null;
    decided_by: string | null;
    reference: string | null;
    decline_reason: string | null;
    account: {
        type: 'bank' | 'gcash';
        provider: string;
        name: string;
        /** In full while it still has to be sent; masked after. */
        number: string;
    };
}

/** [this period, the period before] */
export type Compared = [number, number];

export interface SalesBar {
    date: string;
    label: string;
    short: string;
    sales_cents: number;
    orders: number;
}

export interface AdminOverviewProps {
    range: '7d' | '30d' | '90d' | 'month';
    ranges: { key: AdminOverviewProps['range']; label: string }[];
    period: { from: string; to: string };
    moderation: {
        pending_stores: number;
        suspended_stores: number;
        low_reviews: Compared;
        hidden_reviews: Compared;
        unpublished_products: Compared;
    };
    /** Admins only; null for moderators (no money leaves the server). */
    sales: {
        sales_cents: Compared;
        orders: Compared;
        average_cents: Compared;
        commission_cents: Compared;
        chart: { unit: 'day' | 'week'; bars: SalesBar[] };
    } | null;
    newUsers: Compared | null;
    payouts: { count: number; amount_cents: number } | null;
}
