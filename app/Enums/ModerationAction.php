<?php

namespace App\Enums;

enum ModerationAction: string
{
    case StoreApproved = 'store.approved';
    case StoreRejected = 'store.rejected';

    public function label(): string
    {
        return match ($this) {
            self::StoreApproved => 'Approved the store',
            self::StoreRejected => 'Didn’t approve the store',
        };
    }
}
