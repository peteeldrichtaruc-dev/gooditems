<?php

namespace App\Enums;

enum ModerationAction: string
{
    case StoreApproved = 'store.approved';
    case StoreRejected = 'store.rejected';
    case ProductUnpublished = 'product.unpublished';
    case CommissionChanged = 'commission.changed';
    case StoreCommissionChanged = 'store.commission_changed';
    case PayoutPaid = 'payout.paid';
    case PayoutDeclined = 'payout.declined';
    case ReviewHidden = 'review.hidden';

    public function label(): string
    {
        return match ($this) {
            self::StoreApproved => 'Approved the store',
            self::StoreRejected => 'Didn’t approve the store',
            self::ProductUnpublished => 'Unpublished the product',
            self::CommissionChanged => 'Changed the platform commission',
            self::StoreCommissionChanged => 'Changed the store’s commission',
            self::PayoutPaid => 'Paid the payout',
            self::PayoutDeclined => 'Declined the payout',
            self::ReviewHidden => 'Hid the review',
        };
    }
}
