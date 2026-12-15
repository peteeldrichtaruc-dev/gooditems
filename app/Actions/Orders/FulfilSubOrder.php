<?php

namespace App\Actions\Orders;

use App\Actions\Payments\RequestRefund;
use App\Enums\SubOrderStatus;
use App\Models\Product;
use App\Models\Refund;
use App\Models\SubOrder;
use App\Notifications\ParcelStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a stall's parcel along: packing, shipped (with courier and tracking),
 * delivered, or cancelled before it ships (stock goes back on the shelf).
 * The shopper is emailed when it ships, is delivered or is cancelled.
 * Each move locks the row and re-checks the status, so two tabs or two
 * clicks can't skip a step or cancel a parcel that just shipped.
 */
class FulfilSubOrder
{
    public function startPacking(SubOrder $subOrder): SubOrder
    {
        return $this->move($subOrder, SubOrderStatus::Processing);
    }

    public function ship(SubOrder $subOrder, string $courier, string $trackingNumber): SubOrder
    {
        return $this->move($subOrder, SubOrderStatus::Shipped, [
            'courier' => $courier,
            'tracking_number' => $trackingNumber,
        ]);
    }

    public function deliver(SubOrder $subOrder): SubOrder
    {
        return $this->move($subOrder, SubOrderStatus::Delivered);
    }

    public function cancel(SubOrder $subOrder, string $reason): SubOrder
    {
        return $this->move($subOrder, SubOrderStatus::Cancelled, ['cancel_reason' => $reason], function (SubOrder $locked) {
            foreach ($locked->items as $item) {
                if ($item->product_id !== null) {
                    Product::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }

            // Paid online: this parcel's share goes back to the shopper.
            if ($locked->order->paidOnline() && $locked->order->payment) {
                app(RequestRefund::class)($locked->order->payment, $locked, $locked->total_cents, Refund::PARCEL_CANCELLED);
            }
        });
    }

    /** Fix a typo in the courier or tracking number while the parcel is on the way. */
    public function correctTracking(SubOrder $subOrder, string $courier, string $trackingNumber): SubOrder
    {
        return DB::transaction(function () use ($subOrder, $courier, $trackingNumber) {
            $locked = $this->lock($subOrder);

            if ($locked->status !== SubOrderStatus::Shipped) {
                $this->refuse($locked);
            }

            $locked->forceFill(['courier' => $courier, 'tracking_number' => $trackingNumber])->save();

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  (callable(SubOrder): void)|null  $also
     */
    private function move(SubOrder $subOrder, SubOrderStatus $to, array $attributes = [], ?callable $also = null): SubOrder
    {
        return DB::transaction(function () use ($subOrder, $to, $attributes, $also) {
            $locked = $this->lock($subOrder);

            if (! $locked->status->canMoveTo($to)) {
                $this->refuse($locked);
            }

            $locked->forceFill([...$attributes, 'status' => $to, $to->timestampColumn() => now()])->save();

            if ($also) {
                $also($locked);
            }

            // Sent after the commit, so a rolled-back move never emails anyone.
            if (in_array($to, ParcelStatusChanged::STATUSES, true)) {
                $locked->order->user?->notify(new ParcelStatusChanged($locked));
            }

            return $locked;
        });
    }

    private function lock(SubOrder $subOrder): SubOrder
    {
        return SubOrder::query()->with(['items', 'order.user', 'order.payment'])->lockForUpdate()->findOrFail($subOrder->id);
    }

    private function refuse(SubOrder $locked): never
    {
        throw ValidationException::withMessages([
            'status' => "This order is already “{$locked->status->sellerLabel()}”. Reload to see what changed.",
        ]);
    }
}
