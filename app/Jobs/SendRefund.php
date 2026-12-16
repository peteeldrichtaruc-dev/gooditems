<?php

namespace App\Jobs;

use App\Enums\PaymentStatus;
use App\Exceptions\PayMongoRefused;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\PayMongo;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sends one recorded refund to PayMongo, then keeps the payment's refunded
 * total and the order's payment status in step. Retries when PayMongo can't
 * be reached; a refusal is final and logged for staff to handle.
 */
class SendRefund implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900, 3600];

    public function __construct(public Refund $refund) {}

    public function handle(PayMongo $payMongo): void
    {
        $refund = $this->refund->fresh(['payment']);
        if (! $refund || ! $refund->payment || $refund->provider_refund_id || $refund->status === 'failed') {
            return; // gone, already sent, or refused before
        }

        $payment = $refund->payment;
        if (! $payment->provider_payment_id) {
            Log::error('Refund: payment has no PayMongo payment id', ['refund' => $refund->id]);

            return;
        }

        try {
            $sent = $payMongo->refund(
                $payment->provider_payment_id,
                $refund->amount_cents,
                match ($refund->reason) {
                    Refund::LATE_PAYMENT => 'Paid after the order expired',
                    Refund::PROBLEM_REPORTED => "Problem reported on parcel {$refund->subOrder?->number}",
                    default => "Parcel {$refund->subOrder?->number} cancelled by the stall",
                },
            );
        } catch (PayMongoRefused $e) {
            $refund->forceFill(['status' => 'failed'])->save();
            Log::error('Refund: PayMongo refused it', ['refund' => $refund->id, 'error' => $e->getMessage()]);

            return;
        }

        DB::transaction(function () use ($refund, $payment, $sent) {
            $refund->forceFill(['provider_refund_id' => $sent['id'], 'status' => $sent['status'] === 'succeeded' ? 'succeeded' : 'processing'])->save();

            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $refunded = (int) $payment->refunds()->whereNotNull('provider_refund_id')->sum('amount_cents');
            $payment->forceFill(['refunded_cents' => $refunded]);

            if ($refunded >= $payment->amount_cents) {
                $payment->status = PaymentStatus::Refunded;
                $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
                // A late payment's order stays "not paid in time"; only paid orders become refunded.
                if ($order->payment_status === PaymentStatus::Paid) {
                    $order->forceFill(['payment_status' => PaymentStatus::Refunded])->save();
                }
            }

            $payment->save();
        });
    }
}
