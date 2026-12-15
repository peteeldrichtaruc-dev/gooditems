<?php

namespace App\Actions\Payments;

use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Exceptions\PayMongoUnavailable;
use App\Models\Order;
use App\Models\Product;
use App\Services\PayMongo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * An online order whose time to pay ran out: close its PayMongo checkout,
 * then put the stock back and cancel its parcels. If PayMongo says it was
 * paid after all (the webhook hasn't arrived), it's marked paid instead.
 * Returns what happened: expired, paid, or skipped (try again next run).
 */
class ExpireUnpaidOrder
{
    public const REASON = 'Not paid in time.';

    public function __construct(private PayMongo $payMongo, private MarkOrderPaid $markPaid) {}

    public function __invoke(Order $order): string
    {
        $order->loadMissing('payment');
        $sessionId = $order->payment?->checkout_session_id;

        if ($sessionId) {
            try {
                if (! $this->payMongo->expireCheckoutSession($sessionId)) {
                    // Refused: already paid, already expired, or a payment in progress.
                    $session = $this->payMongo->getCheckoutSession($sessionId);
                    $paid = collect(data_get($session, 'attributes.payments', []))
                        ->contains(fn ($p) => data_get($p, 'attributes.status') === 'paid');

                    if ($paid) {
                        ($this->markPaid)($session);

                        return 'paid';
                    }

                    if (data_get($session, 'attributes.status') !== 'expired') {
                        return 'skipped';
                    }
                }
            } catch (PayMongoUnavailable $e) {
                Log::warning('Expiring order: PayMongo unavailable, will retry', ['order' => $order->number, 'error' => $e->getMessage()]);

                return 'skipped';
            }
        }

        return DB::transaction(function () use ($order) {
            $locked = Order::query()->with('subOrders.items', 'payment')->lockForUpdate()->findOrFail($order->id);
            if ($locked->payment_status !== PaymentStatus::Unpaid) {
                return 'skipped'; // paid (or handled) in the meantime
            }

            foreach ($locked->subOrders as $subOrder) {
                foreach ($subOrder->items as $item) {
                    if ($item->product_id !== null) {
                        Product::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
                    }
                }
                $subOrder->forceFill([
                    'status' => SubOrderStatus::Cancelled,
                    'cancelled_at' => now(),
                    'cancel_reason' => self::REASON,
                ])->save();
            }

            $locked->forceFill(['payment_status' => PaymentStatus::Failed])->save();
            $locked->payment?->forceFill(['status' => PaymentStatus::Failed])->save();

            return 'expired';
        });
    }
}
