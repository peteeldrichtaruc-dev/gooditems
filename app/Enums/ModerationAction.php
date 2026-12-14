<?php

namespace App\Enums;

enum ModerationAction: string
{
    case StoreApproved = 'store.approved';
    case StoreRejected = 'store.rejected';
    case ProductUnpublished = 'product.unpublished';

    public function label(): string
    {
        return match ($this) {
            self::StoreApproved => 'Approved the store',
            self::StoreRejected => 'Didn’t approve the store',
            self::ProductUnpublished => 'Unpublished the product',
        };
    }
}
