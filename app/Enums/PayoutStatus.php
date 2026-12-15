<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case Requested = 'requested';
    case Paid = 'paid';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Requested',
            self::Paid => 'Paid',
            self::Declined => 'Declined',
        };
    }
}
