import { Config } from 'ziggy-js';
import type { StorefrontCategory } from './storefront';

export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    navCategories: StorefrontCategory[];
    ziggy: Config & { location: string };
};
