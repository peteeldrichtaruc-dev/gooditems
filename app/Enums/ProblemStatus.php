<?php

namespace App\Enums;

/** open → awaiting_return → resolved, or escalated → resolved. */
enum ProblemStatus: string
{
    case Open = 'open';
    case AwaitingReturn = 'awaiting_return';
    case Escalated = 'escalated';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Waiting for the stall',
            self::AwaitingReturn => 'Waiting for the item back',
            self::Escalated => 'With the Gooditems team',
            self::Resolved => 'Resolved',
        };
    }

    /** Still being worked on: only one of these per parcel at a time. */
    public function isActive(): bool
    {
        return $this !== self::Resolved;
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return [self::Open->value, self::AwaitingReturn->value, self::Escalated->value];
    }
}
