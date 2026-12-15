<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The shopper paid after the hold ended (the items went back on sale), so it's refunded in full. */
class LatePaymentRefunded extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('payment');
        $amount = OrderPlaced::peso($order->total_cents);
        $method = $order->payment?->refundTo() ?? 'the account you paid with';

        return (new MailMessage)
            ->subject("We’re refunding your payment for {$order->number}")
            ->greeting("Hi {$notifiable->name},")
            ->line("Your payment of **{$amount}** for order {$order->number} reached us after the time to pay had ended, so the order was already cancelled and its items went back on sale.")
            ->line("We’re refunding the full {$amount} to {$method}. Refunds usually show within a few days, depending on your bank or wallet.")
            ->action('Shop again', route('products.index'))
            ->salutation('The '.config('app.name').' team');
    }
}
