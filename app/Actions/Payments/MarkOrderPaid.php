<?php

namespace App\Actions\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Notifications\LatePaymentRefunded;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderPlaced;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * PayMongo confirmed a checkout session was paid: record it, release the
 * order to its stalls and send the order emails (after the commit). Safe to
 * run twice. Returns false when the session isn't ours or doesn't add up.
 */
class MarkOrderPaid
{
    public function __construct(private RequestRefund $requestRefund) {}

    /**
     * @param  array<string, mixed>  $session  the checkout_session resource from the event
     */
    public function __invoke(array $session): bool
    {
        $sessionId = (string) data_get($session, 'id');
        $paid = collect(data_get($session, 'attributes.payments', []))
            ->first(fn ($p) => data_get($p, 'attributes.status') === 'paid');

        if (! $paid) {
            Log::warning('PayMongo: paid event without a paid payment', ['session' => $sessionId]);

            return false;
        }

        return DB::transaction(function () use ($sessionId, $session, $paid) {
            $payment = Payment::query()->where('checkout_session_id', $sessionId)->lockForUpdate()->first();
            if (! $payment) {
                Log::warning('PayMongo: paid event for an unknown checkout session', ['session' => $sessionId]);

                return false;
            }

            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $amount = (int) data_get($paid, 'attributes.amount');

            if ($amount !== $order->total_cents) {
                Log::error('PayMongo: paid amount differs from the order total', [
                    'order' => $order->number, 'paid' => $amount, 'total' => $order->total_cents,
                ]);

                return false;
            }

            if ($payment->status === PaymentStatus::Paid) {
                return true; // already recorded
            }

            $payment->fill([
                'status' => PaymentStatus::Paid,
                'provider_payment_id' => data_get($paid, 'id'),
                'method' => data_get($session, 'attributes.payment_method_used') ?? data_get($paid, 'attributes.source.type'),
                'paid_at' => now(),
            ])->save();

            if ($order->payment_status !== PaymentStatus::Unpaid) {
                // Paid after the hold ran out (its stock went back): refund all of it.
                Log::warning('PayMongo: order paid after it was no longer waiting, refunding', [
                    'order' => $order->number, 'status' => $order->payment_status->value,
                ]);
                ($this->requestRefund)($payment, null, $amount, Refund::LATE_PAYMENT);
                DB::afterCommit(fn () => $order->load('user', 'payment')->user?->notify(new LatePaymentRefunded($order)));

                return true;
            }

            $order->forceFill(['payment_status' => PaymentStatus::Paid, 'payment_expires_at' => null])->save();

            DB::afterCommit(fn () => $this->announce($order));

            return true;
        });
    }

    private function announce(Order $order): void
    {
        $order->load('user', 'subOrders.store.user');
        $order->user?->notify(new OrderPlaced($order));
        foreach ($order->subOrders as $subOrder) {
            $subOrder->store->user->notify(new NewOrderReceived($subOrder));
        }
    }
}
