import type { SubOrderStatus } from '@/types/account';

/** Badge tone per stall-order status (DESIGN.md › Order pages). */
export const statusTone: Record<
    SubOrderStatus,
    'neutral' | 'ink' | 'tarp' | 'sun'
> = {
    pending: 'sun',
    processing: 'tarp',
    shipped: 'tarp',
    delivered: 'ink',
    cancelled: 'neutral',
};
