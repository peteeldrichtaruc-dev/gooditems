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
