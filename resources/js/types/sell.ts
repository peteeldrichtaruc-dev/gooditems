/*
 * Seller application props (StoreApplicationController, SellController).
 */
import type { StoreStatus } from '@/types';

export interface StoreApplication {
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
    status: StoreStatus;
    status_label: string;
    rejection_reason: string | null;
    suspension_reason: string | null;
    submitted_at: string | null;
    reviewed_at: string | null;
}

/** What the /sell page offers whoever is looking. */
export type SellNextStep =
    'sign-up' | 'confirm-email' | 'apply' | 'application';

export interface SellPageProps {
    next: SellNextStep;
    application: Pick<
        StoreApplication,
        'name' | 'status' | 'status_label'
    > | null;
}

/** Badge tone per status (DESIGN.md › Badge). */
export const statusTone: Record<StoreStatus, 'warning' | 'brand' | 'ink'> = {
    pending: 'warning',
    approved: 'brand',
    rejected: 'ink',
    suspended: 'ink',
};
