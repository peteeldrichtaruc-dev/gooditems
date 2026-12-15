import type { ParcelStep, SubOrderStatus } from '@/types/account';
import type { StorefrontProduct } from '@/types/storefront';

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
    shipping_fee_cents: number | null;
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

export interface VendorOrderDetail {
    number: string;
    placed_at: string;
    status: SubOrderStatus;
    status_label: string;
    items_cents: number;
    shipping_cents: number;
    total_cents: number;
    payment_label: string;
    paid_online: boolean;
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
