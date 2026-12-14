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
        key: 'logo' | 'banner' | 'shipping';
        label: string;
        done: boolean;
    }[];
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
