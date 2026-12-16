<?php

namespace App\Actions\Payments;

use App\Exceptions\PayMongoUnavailable;
use App\Models\Order;
use App\Services\PayMongo;
use Illuminate\Support\Facades\Log;

/**
 * A shopper is back from PayMongo's page and the order still says unpaid: ask
 * PayMongo once about the checkout, and record the payment if it went through.
 * The webhook may arrive before or after; MarkOrderPaid records it only once.
 * If PayMongo can't be reached, the page keeps waiting for the webhook.
 */
class ConfirmReturnedPayment
{
    public function __construct(private PayMongo $payMongo, private MarkOrderPaid $markPaid) {}

    /** @return bool whether the order is paid now */
    public function __invoke(Order $order): bool
    {
        $order->loadMissing('payment');
        $sessionId = $order->payment?->checkout_session_id;

        if (! $order->awaitingPayment() || ! $sessionId) {
            return false;
        }

        try {
            $session = $this->payMongo->getCheckoutSession($sessionId);
        } catch (PayMongoUnavailable $e) {
            Log::info('Back from PayMongo: couldn’t check the payment, waiting for the webhook', ['order' => $order->number, 'error' => $e->getMessage()]);

            return false;
        }

        $paid = collect(data_get($session, 'attributes.payments', []))
            ->contains(fn ($p) => data_get($p, 'attributes.status') === 'paid');

        return $paid && ($this->markPaid)($session);
    }
}
