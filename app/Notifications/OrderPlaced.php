<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\ProblemReport;
use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/** To the shopper: what they ordered, what each parcel costs on delivery, where it goes. */
class OrderPlaced extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order)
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
        $order = $this->order->loadMissing('payment', 'subOrders.store', 'subOrders.items');
        $parcels = $order->subOrders->count();
        $online = $order->paidOnline();

        $mail = (new MailMessage)
            ->subject("Your order {$order->number} is placed")
            ->greeting("Thank you, {$notifiable->name}.")
            ->line(match (true) {
                $online && $parcels > 1 => "{$order->paymentLabel()}, so there’s nothing to pay when the parcels arrive. Your order is with {$parcels} stalls, and each one packs and ships its own parcel.",
                $online => "{$order->paymentLabel()}, so there’s nothing to pay when the parcel arrives. Your order is with the stall.",
                $parcels > 1 => "Your order is with {$parcels} stalls. Each one packs and ships its own parcel, and you pay each courier in cash when it arrives.",
                default => 'Your order is with the stall. You pay the courier in cash when it arrives.',
            });

        foreach ($order->subOrders as $subOrder) {
            /** @var SubOrder $subOrder */
            $mail->line($online
                ? "**{$subOrder->store->name}**: ".self::peso($subOrder->total_cents)
                : "**{$subOrder->store->name}**: pay ".self::peso($subOrder->total_cents).' on delivery');
            foreach ($subOrder->items as $item) {
                $mail->line("- {$item->quantity} × {$item->product_name}, ".self::peso($item->line_cents));
            }
            $mail->line('- Shipping: '.($subOrder->shipping_cents === 0 ? 'free' : self::peso($subOrder->shipping_cents)));
        }

        $d = $order->delivery();

        return $mail
            ->line('**Total: '.self::peso($order->total_cents).'**')
            ->line("Delivering to {$d['recipient_name']} ({$d['phone']}), ".implode(', ', $d['lines']).'.')
            ->action('See your order', route('account.orders.show', $order))
            ->line('Something wrong when a parcel arrives? You can report it from your order page within '.ProblemReport::REPORT_DAYS.' days. [How returns and refunds work]('.route('legal.refunds').')')
            ->salutation("The {$app} team");
    }

    public static function peso(int $cents): string
    {
        return '₱'.Number::format($cents / 100, precision: 2);
    }
}
