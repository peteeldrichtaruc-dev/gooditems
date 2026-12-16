<?php

namespace App\Support;

use App\Models\SubOrder;

/**
 * What can still be refunded on a parcel: its items plus shipping, minus every
 * refund already made (failed ones don't count). Shipping comes back only with
 * a full refund, so a partial refund is capped at the items left.
 */
class Refundable
{
    /** @return array{items_cents: int, shipping_cents: int, total_cents: int} */
    public static function for(SubOrder $subOrder): array
    {
        $refunded = $subOrder->refunds()
            ->where('status', '!=', 'failed')
            ->toBase()
            ->selectRaw('coalesce(sum(items_cents), 0) as items, coalesce(sum(shipping_cents), 0) as shipping')
            ->first();

        $items = max(0, $subOrder->items_cents - (int) $refunded->items);
        $shipping = max(0, $subOrder->shipping_cents - (int) $refunded->shipping);

        return ['items_cents' => $items, 'shipping_cents' => $shipping, 'total_cents' => $items + $shipping];
    }
}
