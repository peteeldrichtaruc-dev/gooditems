<?php

namespace App\Notifications;

use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the store owner: their part of an order, what to collect, and where to ship it. */
class NewOrderReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public SubOrder $subOrder)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = config('app.name');
        $subOrder = $this->subOrder->loadMissing('store', 'items', 'order');
        $d = $subOrder->order->delivery();

        $mail = (new MailMessage)
            ->subject("New order {$subOrder->number} for {$subOrder->store->name}")
            ->greeting("A new order, {$notifiable->name}.")
            ->line('Pack these items:');

        foreach ($subOrder->items as $item) {
            $mail->line("- {$item->quantity} × {$item->product_name}".($item->sku ? " ({$item->sku})" : ''));
        }

        return $mail
            ->line("Ship to {$d['recipient_name']}, {$d['phone']}:")
            ->line(implode(', ', [...$d['lines'], $d['region']]).'.')
            ->line(($subOrder->order->paidOnline()
                ? 'Paid online: the courier collects nothing. Order total **'
                : 'Cash on Delivery: the courier collects **')
                .OrderPlaced::peso($subOrder->total_cents).'** ('
                .OrderPlaced::peso($subOrder->items_cents).' for the items, '
                .($subOrder->shipping_cents === 0 ? 'free shipping' : OrderPlaced::peso($subOrder->shipping_cents).' shipping').').')
            ->action('Open your seller dashboard', route('vendor.dashboard'))
            ->salutation("The {$app} team");
    }
}
