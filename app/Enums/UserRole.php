<?php

namespace App\Enums;

enum UserRole: string
{
    case User = 'user';
    case Moderator = 'moderator';
    case Admin = 'admin';

    /** Platform staff: can open /admin. */
    public function isStaff(): bool
    {
        return $this === self::Moderator || $this === self::Admin;
    }

    public function label(): string
    {
        return match ($this) {
            self::User => 'Customer',
            self::Moderator => 'Moderator',
            self::Admin => 'Admin',
        };
    }
}
