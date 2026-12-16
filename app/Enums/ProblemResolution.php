<?php

namespace App\Enums;

enum ProblemResolution: string
{
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';
    case Replaced = 'replaced';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Refunded => 'Refunded',
            self::PartiallyRefunded => 'Partly refunded',
            self::Replaced => 'Replaced',
            self::Declined => 'Declined',
        };
    }
}
