import type { CategoryIcon } from '@/types/storefront';

/* Problems with delivered parcels (App\Http\Controllers\Account\ProblemController). */

export type ProblemStatus =
    'open' | 'awaiting_return' | 'escalated' | 'resolved';

export interface Choice {
    value: string;
    label: string;
}

export interface ProblemFormItem {
    id: number;
    name: string;
    quantity: number;
    unit_price_cents: number;
    image_url: string | null;
    category_icon: CategoryIcon | null;
}

export interface ProblemFormParcel {
    number: string;
    order_number: string;
    store_name: string;
    delivered_at: string;
    report_until: string;
    paid_online: boolean;
    items: ProblemFormItem[];
}

export type ProblemResolution =
    'refunded' | 'partially_refunded' | 'replaced' | 'declined';

export type StallResponse =
    'refund' | 'partial_refund' | 'replacement' | 'return' | 'decline';

export interface ProblemRefund {
    id: number;
    amount_cents: number;
    shipping_cents: number;
    method: 'paymongo' | 'gcash' | 'bank';
    method_label: string;
    reference: string | null;
    status: string;
    status_label: string;
    created_at: string;
}

/** App\Support\ProblemDetails: one report as the shopper, the stall or staff see it. */
export interface ProblemDetail {
    id: number;
    reference: string;
    status: ProblemStatus;
    status_label: string;
    resolution: ProblemResolution | null;
    resolution_label: string | null;
    reason: string;
    reason_value: string;
    wanted: string;
    note: string;
    created_at: string;
    reply_due_at: string;
    reply_due_iso: string;
    /** Open, and the stall's time to reply has passed. */
    overdue: boolean;
    parcel: {
        number: string;
        order_number: string;
        store_name: string;
        store_slug: string;
        paid_online: boolean;
        items_cents: number;
        shipping_cents: number;
        total_cents: number;
        delivered_at: string | null;
        /** Stall and staff only. */
        recipient_name: string | null;
        phone: string | null;
    };
    items: {
        id: number;
        name: string;
        sku: string | null;
        quantity: number;
        bought: number;
        unit_price_cents: number;
        image_url: string | null;
        category_icon: CategoryIcon | null;
    }[];
    photos: { id: number; thumb_url: string; url: string }[];
    /** Shopper only, masked: "GCash •••• 4567". */
    refund_to: string | null;
    /** Stall and staff only, in full: where to send a Cash on Delivery refund. */
    refund_account: {
        type: 'gcash' | 'bank';
        label: string;
        name: string;
        number: string;
    } | null;
    stall: {
        response: StallResponse;
        response_label: string;
        note: string | null;
        responded_at: string | null;
        return_requested_at: string | null;
        return_received_at: string | null;
        return_restocked: boolean;
        replacement: {
            courier: string;
            tracking: string;
            shipped_at: string | null;
        } | null;
    } | null;
    escalation: { at: string; reason: string; note: string | null } | null;
    /** Staff decided; final in the app. */
    decision: { note: string; at: string } | null;
    refunds: ProblemRefund[];
    refundable: {
        items_cents: number;
        shipping_cents: number;
        total_cents: number;
    };
}

export interface VendorProblemRow {
    id: number;
    reference: string;
    parcel: string;
    reason: string;
    wanted: string;
    status: ProblemStatus;
    status_label: string;
    items: string;
    reply_due_at: string | null;
    overdue: boolean;
    created_at: string;
}

export interface ProblemRow {
    id: number;
    reference: string;
    parcel: string;
    order_number: string;
    store_name: string;
    reason: string;
    status: ProblemStatus;
    status_label: string;
    created_at: string;
}

/** Badge tone per status (Badge: sun needs attention, tarp in progress). */
export const problemTone: Record<
    ProblemStatus,
    'neutral' | 'ink' | 'brand' | 'warning'
> = {
    open: 'warning',
    awaiting_return: 'brand',
    escalated: 'warning',
    resolved: 'neutral',
};
