import type { CategoryIcon } from './storefront';
/** A saved address as the list and checkout show it (Address::toCard). */
export interface AddressCard {
    id: number;
    label: string | null;
    recipient_name: string;
    /** "0917 123 4567" */
    phone: string;
    lines: string[];
    /** The region's label, like "NCR (Metro Manila)". */
    region: string;
    is_default: boolean;
}

/** The address form's fields (Address::toForm, or blank). */
export interface AddressFormFields {
    label: string;
    recipient_name: string;
    phone: string;
    street: string;
    barangay: string;
    city: string;
    province: string;
    /** null until chosen, so the select shows its "Choose a region" prompt. */
    region: string | null;
    postal_code: string;
    is_default: boolean;
}

export interface RegionOption {
    value: string;
    label: string;
}

export type SubOrderStatus =
    'pending' | 'processing' | 'shipped' | 'delivered' | 'cancelled';

export interface OrderSummary {
    number: string;
    placed_at: string;
    total_cents: number;
    item_count: number;
    stalls: { name: string; status: SubOrderStatus; status_label: string }[];
}

export interface OrderItemLine {
    id: number;
    /** The shopper's rating, once given */
    review: { rating: number } | null;
    /** Delivered, not rated yet, not from their own store */
    can_review: boolean;
    name: string;
    /** null once the product is no longer for sale */
    slug: string | null;
    image_url: string | null;
    category_icon: CategoryIcon | null;
    unit_price_cents: number;
    quantity: number;
    line_cents: number;
}

/** One step a parcel reached, with its time (ISO). */
export interface ParcelStep {
    step: 'placed' | 'processing' | 'shipped' | 'delivered' | 'cancelled';
    label: string;
    at: string;
}

export type PaymentStatus = 'unpaid' | 'paid' | 'failed' | 'refunded';

export interface OrderDetail {
    number: string;
    placed_at: string;
    /** "Cash on Delivery", "Paid with GCash", "Online payment, not paid yet" */
    payment: string;
    payment_method: 'cod' | 'online';
    payment_status: PaymentStatus;
    /** Online and still waiting for PayMongo to confirm. */
    awaiting_payment: boolean;
    /** ISO time the held items go back on sale, while awaiting payment. */
    payment_expires_at: string | null;
    /** "Pay now" can be used (own order, waiting, still open). */
    can_pay: boolean;
    /** Sent back through PayMongo so far. */
    refunded_cents: number;
    /** Paid after the hold ended, so refunded in full. */
    late_refund: boolean;
    items_cents: number;
    shipping_cents: number;
    total_cents: number;
    email: string;
    delivery: {
        recipient_name: string;
        phone: string;
        lines: string[];
        region: string;
    };
    sub_orders: {
        number: string;
        status: SubOrderStatus;
        status_label: string;
        store: { name: string; slug: string; stall: number | null };
        items_cents: number;
        shipping_cents: number;
        total_cents: number;
        courier: string | null;
        tracking_number: string | null;
        cancel_reason: string | null;
        /** Delivered, within 7 days, nothing open: "Report a problem". */
        can_report: boolean;
        report_until: string | null;
        /** The latest problem report on this parcel. */
        problem: {
            id: number;
            status: import('./problems').ProblemStatus;
            status_label: string;
            reason: string;
        } | null;
        /** Cancelled after being paid online: its share is refunded. */
        refunded: boolean;
        timeline: ParcelStep[];
        items: OrderItemLine[];
    }[];
}

/** Something delivered that the shopper can rate. */
export interface ReviewableItem {
    id: number;
    name: string;
    image_url: string | null;
    category_icon: CategoryIcon | null;
    delivered_at: string | null;
}

export interface ReviewFormItem extends ReviewableItem {
    store_name: string;
    order_number: string;
}

/** A review on the author's own "Your reviews" page. */
export interface OwnReview {
    id: number;
    name: string;
    /** null once the product is no longer for sale */
    slug: string | null;
    image_url: string | null;
    category_icon: CategoryIcon | null;
    rating: number;
    body: string | null;
    created_at: string;
    reply: string | null;
    store_name: string;
    /** Set when staff hid it */
    hidden_reason: string | null;
}

/** A browser signed in to the account, on "Signed-in devices". */
export interface SignedInDevice {
    /** For example "Chrome on Windows" or "Safari on iOS" */
    device: string;
    mobile: boolean;
    ip: string | null;
    /** Relative, for example "5 minutes ago" */
    last_active: string;
    /** This browser: signing out others leaves it signed in */
    current: boolean;
}
