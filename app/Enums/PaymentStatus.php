<?php

namespace App\Enums;

/**
 * Where an order's money stands. Cash on Delivery orders stay unpaid here;
 * the courier collects per parcel. Online orders are paid only when a
 * verified PayMongo webhook says so, never because the shopper came back.
 */
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Not paid yet',
            self::Paid => 'Paid',
            self::Failed => 'Not paid',
            self::Refunded => 'Refunded',
        };
    }
}
