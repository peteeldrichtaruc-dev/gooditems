<?php

namespace App\Enums;

/** A store's part of an order. Chunk 6 moves it along; cancelled restores stock. */
enum SubOrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for the stall',
            self::Processing => 'Being packed',
            self::Shipped => 'On the way',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }
}
