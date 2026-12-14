/*
 * Admin props (App\Http\Controllers\Admin\StoreController).
 */
import type { Paginated, StoreStatus } from '@/types';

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
