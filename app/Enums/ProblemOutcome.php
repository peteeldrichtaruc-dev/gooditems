<?php

namespace App\Enums;

/** What the shopper would like (a request, not a promise). */
enum ProblemOutcome: string
{
    case Refund = 'refund';
    case Replacement = 'replacement';

    public function label(): string
    {
        return match ($this) {
            self::Refund => 'A refund',
            self::Replacement => 'A replacement',
        };
    }
}
