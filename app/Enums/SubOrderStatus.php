<?php

namespace App\Enums;

/**
 * A store's part of an order. It only moves forward:
 * pending → processing → shipped → delivered, and cancelled only before shipping.
 */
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

    /** The seller's name for the status, in their own order list. */
    public function sellerLabel(): string
    {
        return match ($this) {
            self::Pending => 'New',
            self::Processing => 'Packing',
            default => $this->label(),
        };
    }

    /** The one step forward from here, if any. Cancelling is separate. */
    public function next(): ?self
    {
        return match ($this) {
            self::Pending => self::Processing,
            self::Processing => self::Shipped,
            self::Shipped => self::Delivered,
            default => null,
        };
    }

    public function canMoveTo(self $status): bool
    {
        return $status === self::Cancelled ? $this->canCancel() : $this->next() === $status;
    }

    public function canCancel(): bool
    {
        return in_array($this, [self::Pending, self::Processing], true);
    }

    /** The column that records when the parcel reached this status. */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Processing => 'processing_at',
            self::Shipped => 'shipped_at',
            self::Delivered => 'delivered_at',
            self::Cancelled => 'cancelled_at',
            self::Pending => null,
        };
    }
}
