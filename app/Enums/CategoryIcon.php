<?php

namespace App\Enums;

/**
 * Icons the storefront can draw for a category (resources/js/Components/categoryIcons.ts).
 * Add a case here and its Lucide icon there together.
 */
enum CategoryIcon: string
{
    case Coffee = 'coffee';
    case Kitchen = 'kitchen';
    case Bag = 'bag';
    case Bath = 'bath';
    case Lamp = 'lamp';
    case Snack = 'snack';

    public function label(): string
    {
        return match ($this) {
            self::Coffee => 'Coffee cup',
            self::Kitchen => 'Fork and knife',
            self::Bag => 'Bag',
            self::Bath => 'Bathtub',
            self::Lamp => 'Lamp',
            self::Snack => 'Cookie',
        };
    }
}
