<?php

namespace App\Actions\Payments;

use App\Jobs\SendRefund;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SubOrder;

/**
 * Records a refund to send and queues it (after the surrounding transaction
 * commits). One refund per parcel; the queued job talks to PayMongo and
 * retries if it can't be reached.
 */
class RequestRefund
{
    public function __invoke(Payment $payment, ?SubOrder $subOrder, int $amount, string $reason): Refund
    {
        $refund = $payment->refunds()->firstOrCreate(
            ['sub_order_id' => $subOrder?->id, 'reason' => $reason],
            ['amount_cents' => $amount, 'items_cents' => $subOrder?->items_cents ?? 0, 'shipping_cents' => $subOrder?->shipping_cents ?? 0, 'from_platform' => true],
        );

        SendRefund::dispatch($refund)->afterCommit();

        return $refund;
    }
}
