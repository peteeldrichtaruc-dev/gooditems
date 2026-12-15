<?php

namespace App\Actions\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\PayMongo;

/**
 * Where to send the shopper to pay an online order. Reuses the order's
 * PayMongo checkout while it's open; otherwise opens one and records it.
 * Throws PayMongoUnavailable if PayMongo can't be reached.
 */
class StartOnlinePayment
{
    public function __construct(private PayMongo $payMongo) {}

    public function __invoke(Order $order): string
    {
        $payment = $order->payment;
        if ($payment?->checkout_url && $payment->status === PaymentStatus::Unpaid) {
            return $payment->checkout_url;
        }

        $back = route('account.orders.show', $order);
        $session = $this->payMongo->createCheckoutSession(
            $order,
            successUrl: $back.'?payment=done',
            cancelUrl: $back.'?payment=cancelled',
        );

        $order->payment()->updateOrCreate([], [
            'checkout_session_id' => $session['id'],
            'checkout_url' => $session['checkout_url'],
            'amount_cents' => $order->total_cents,
            'status' => PaymentStatus::Unpaid,
        ]);

        return $session['checkout_url'];
    }
}
