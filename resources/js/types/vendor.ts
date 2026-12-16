import type { ParcelStep, SubOrderStatus } from '@/types/account';
import type { RatingSummary, StorefrontProduct } from '@/types/storefront';

/*
 * Seller dashboard and public store page props.
 */
export interface VendorDashboardProps {
    store: {
        name: string;
        slug: string;
        stall_number: number;
        town: string;
        logo_url: string | null;
        shipping_fee_cents: number | null;
    };
    checklist: {
        key: 'logo' | 'banner' | 'shipping' | 'product';
        label: string;
        done: boolean;
    }[];
    orders: { new: number; packing: number; shipped: number };
    earnings: EarningsSummary;
    codLimit: CodLimitState;
    products: {
        total: number;
        published: number;
        drafts: number;
        sold_out: number;
    };
}

export interface VendorProductRow {
    id: number;
    name: string;
    sku: string | null;
    category: string | null;
    status: 'draft' | 'published';
    status_label: string;
    price_cents: number | null;
    stock: number;
    stock_state: 'in_stock' | 'low' | 'sold_out';
    image_url: string | null;
    unpublished_by_staff: boolean;
}

export interface VendorProductForm {
    id: number;
    name: string;
    slug: string;
    slug_locked: boolean;
    description: string;
    category_id: number | null;
    price: string;
    compare_at: string;
    stock: number;
    sku: string;
    status: 'draft' | 'published';
    unpublished_reason: string | null;
    unpublished_at: string | null;
    images: { id: number; url: string; alt: string }[];
}

export interface VendorStoreProfile {
    name: string;
    slug: string;
    tagline: string;
    description: string;
    logo_url: string | null;
    banner_url: string | null;
    contact_email: string | null;
    contact_phone: string | null;
    address_street: string;
    address_barangay: string;
    address_city: string;
    address_province: string;
    address_region: string;
    address_postal_code: string;
    /** Pesos as typed ("120.00"); null until the seller sets it. */
    shipping_fee: string | null;
}

export type PublicStoreProduct = StorefrontProduct;

export interface PublicStore {
    name: string;
    slug: string;
    stall: number;
    tagline: string;
    description: string;
    town: string;
    logo_url: string | null;
    banner_url: string | null;
    banner_srcset: string | null;
    shipping_fee_cents: number | null;
    /** Shoppers can pay this stall's items by Cash on Delivery. */
    cod: boolean;
    rating: RatingSummary | null;
}

/** One parcel in the seller's order list. */
export interface VendorOrderRow {
    number: string;
    placed_at: string;
    recipient_name: string;
    city: string;
    item_count: number;
    total_cents: number;
    /** Paid online: the courier collects nothing. */
    paid_online: boolean;
    status: SubOrderStatus;
    status_label: string;
}

export interface VendorOrderItem {
    id: number;
    name: string;
    sku: string | null;
    unit_price_cents: number;
    quantity: number;
    line_cents: number;
    image_url: string | null;
    /** Set while the product still exists in this store, for the edit link. */
    product_id: number | null;
}

export interface VendorOrderProblem {
    id: number;
    reference: string;
    reason: string;
    status: import('./problems').ProblemStatus;
    status_label: string;
    needs_you: boolean;
    reply_due_at: string | null;
}

export interface VendorOrderDetail {
    number: string;
    problem: VendorOrderProblem | null;
    placed_at: string;
    status: SubOrderStatus;
    status_label: string;
    items_cents: number;
    shipping_cents: number;
    total_cents: number;
    payment_label: string;
    paid_online: boolean;
    /** "10%": the rate fixed when the order was placed. */
    commission_label: string;
    commission_cents: number;
    /** What the stall keeps: total minus commission. */
    net_cents: number;
    courier: string | null;
    tracking_number: string | null;
    cancel_reason: string | null;
    delivery: {
        recipient_name: string;
        phone: string;
        lines: string[];
        region: string;
    };
    timeline: ParcelStep[];
    items: VendorOrderItem[];
}

/** A refund made after a problem report: its own line on the earnings page. */
export interface EarningsRefund {
    id: number;
    parcel: string;
    problem_id: number | null;
    online: boolean;
    amount_cents: number;
    commission_returned_cents: number;
    created_at: string;
}

/** Money a stall sent Gooditems for what it owed. Staff-only fields are null for sellers. */
export interface SettlementRow {
    id: number;
    amount_cents: number;
    method: string;
    reference: string;
    /** YYYY-MM-DD */
    received_on: string;
    note: string | null;
    recorded_by: string | null;
    voided: boolean;
    void_reason: string | null;
    voided_at: string | null;
    voided_by: string | null;
}

/** The most a stall may owe before Cash on Delivery turns off for its items. */
export interface CodLimitState {
    limit_cents: number;
    blocked: boolean;
}

/** Where a stall sends what it owes; a way that isn't set is null. */
export interface SettleDetails {
    gcash: { number: string; name: string } | null;
    bank: { bank: string; name: string; number: string } | null;
    email: string;
}

export interface EarningsSummary {
    /** Refunds after problem reports, and the commission returned on them. */
    refunded_cents: number;
    commission_returned_cents: number;
    /** Online parcels delivered: the stall's share, to be paid out. */
    available_cents: number;
    /** Online parcels not delivered yet. */
    pending_cents: number;
    /** Commission on delivered Cash on Delivery parcels. */
    cod_owed_cents: number;
    /** Commission on Cash on Delivery parcels still on their way. */
    cod_pending_cents: number;
    sales_cents: number;
    commission_cents: number;
    /** A payout asked for, not sent yet. */
    requested_cents: number;
    paid_out_cents: number;
    /** Paid to Gooditems for what the stall owed (settlements, not voided). */
    settled_cents: number;
    /** available − owed − requested − paid out + settled. Below zero: the stall owes Gooditems. */
    balance_cents: number;
}

export type EarningsTab = 'all' | 'available' | 'pending' | 'cod';

export interface EarningsRow {
    number: string;
    placed_at: string;
    online: boolean;
    total_cents: number;
    commission_cents: number;
    net_cents: number;
    state: 'available' | 'pending' | 'cod_owed' | 'cod_pending';
}

export interface PayoutAccountCard {
    type: 'bank' | 'gcash';
    bank_name: string | null;
    account_name: string;
    masked_number: string;
    label: string;
}

export type PayoutStatus = 'requested' | 'paid' | 'declined';

export interface PayoutRow {
    id: number;
    amount_cents: number;
    status: PayoutStatus;
    status_label: string;
    /** "GCash •••• 6543" */
    account: string;
    reference: string | null;
    decline_reason: string | null;
    requested_at: string;
    decided_at: string | null;
}

export interface PayoutPanel {
    minimum_cents: number;
    /** Why a payout can't be asked for right now; null when it can. */
    blocked: 'no_account' | 'open' | 'below_minimum' | null;
    history: PayoutRow[];
}

/** A review on the seller's reviews page. */
export interface VendorReviewRow {
    id: number;
    product: string;
    /** null once the product is off sale */
    product_url: string | null;
    rating: number;
    body: string | null;
    author: string;
    created_at: string;
    order_number: string;
    reply: string | null;
    replied_at: string | null;
    can_reply: boolean;
}
