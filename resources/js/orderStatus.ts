import type { ParcelStep, SubOrderStatus } from '@/types/account';

/** Badge tone per stall-order status (DESIGN.md › Order pages). */
export const statusTone: Record<
    SubOrderStatus,
    'neutral' | 'ink' | 'brand' | 'warning' | 'soft'
> = {
    pending: 'soft',
    processing: 'brand',
    shipped: 'brand',
    delivered: 'ink',
    cancelled: 'neutral',
};

/** "Dec 11", Manila time: for the parcel progress strip. */
export const shortManilaDate = (iso: string) =>
    new Intl.DateTimeFormat('en-PH', {
        month: 'short',
        day: 'numeric',
        timeZone: 'Asia/Manila',
    }).format(new Date(iso));

/** "3:35 PM", Manila time: when a held online order lets its items go. */
export const manilaTime = (iso: string) =>
    new Intl.DateTimeFormat('en-PH', {
        hour: 'numeric',
        minute: '2-digit',
        timeZone: 'Asia/Manila',
    }).format(new Date(iso));

const progressSteps = [
    ['placed', 'Placed'],
    ['processing', 'Packed'],
    ['shipped', 'Shipped'],
    ['delivered', 'Delivered'],
] as const;

/**
 * The parcel's progress strip: the four steps with the date each was reached,
 * or, for a cancelled parcel, the steps it reached and then "Cancelled".
 */
export function parcelProgress(timeline: ParcelStep[]) {
    const at = (step: ParcelStep['step']) =>
        timeline.find((entry) => entry.step === step)?.at ?? null;
    const cancelledAt = at('cancelled');

    if (cancelledAt) {
        return [
            ...progressSteps
                .filter(([step]) => at(step))
                .map(([step, label]) => ({ step, label, at: at(step) })),
            { step: 'cancelled' as const, label: 'Cancelled', at: cancelledAt },
        ];
    }

    return progressSteps.map(([step, label]) => ({
        step,
        label,
        at: at(step),
    }));
}
