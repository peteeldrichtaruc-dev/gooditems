<?php

namespace App\Enums;

/** What went wrong with a delivered parcel (ProblemReport::reason). */
enum ProblemReason: string
{
    case Damaged = 'damaged';
    case WrongItem = 'wrong_item';
    case MissingItem = 'missing_item';
    case NotAsDescribed = 'not_as_described';
    case NotReceived = 'not_received';

    public function label(): string
    {
        return match ($this) {
            self::Damaged => 'Arrived damaged',
            self::WrongItem => 'Wrong item',
            self::MissingItem => 'Something’s missing',
            self::NotAsDescribed => 'Not as described',
            self::NotReceived => 'Never arrived',
        };
    }
}
