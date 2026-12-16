import type { PageMeta } from '@/types/storefront';

/** config/gooditems.php › contact (App\Support\Legal::contact). */
export interface Contact {
    legal_name: string;
    support_email: string;
    privacy_email: string;
    legal_email: string;
    sellers_email: string;
    business_address: string;
}

export type LegalKey = 'terms' | 'seller-terms' | 'privacy';

export interface LegalPageProps {
    document: {
        key: LegalKey;
        title: string;
        version: string;
        effective: string;
        effective_iso: string;
        upcoming: boolean;
        summary: string;
        /** Server-rendered from resources/legal/*.md; raw HTML is stripped from the source. */
        html: string;
        toc: { id: string; title: string }[];
    };
    documents: { key: LegalKey; title: string; url: string }[];
    contact: Contact;
    meta: PageMeta;
}
