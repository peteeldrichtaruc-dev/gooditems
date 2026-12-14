<?php

namespace App\Enums;

enum StoreStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'In review',
            self::Approved => 'Approved',
            self::Rejected => 'Not approved',
            self::Suspended => 'Suspended',
        };
    }

    /** The owner may still change the application (and resubmit it). */
    public function isEditableApplication(): bool
    {
        return in_array($this, [self::Pending, self::Rejected], true);
    }
}
