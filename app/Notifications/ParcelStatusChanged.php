<?php

namespace App\Notifications;

use App\Enums\SubOrderStatus;
use App\Models\ProblemReport;
use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the shopper when a stall's parcel ships, is delivered or is cancelled.
 * "Being packed" shows on the order page only; it needs nothing from them.
 */
class ParcelStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    /** The statuses worth an email. */
    public const STATUSES = [SubOrderStatus::Shipped, SubOrderStatus::Delivered, SubOrderStatus::Cancelled];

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
        $parcel = $this->subOrder->loadMissing('store', 'items', 'order.subOrders', 'order.payment');
        $store = $parcel->store->name;
        $amount = OrderPlaced::peso($parcel->total_cents);

        $mail = (new MailMessage)->greeting("Hi {$notifiable->name},");

        match ($parcel->status) {
            SubOrderStatus::Shipped => $mail
                ->subject("Your parcel from {$store} is on the way")
                ->line("{$store} handed parcel {$parcel->number} to **{$parcel->courier}**.")
                ->line("Tracking number: **{$parcel->tracking_number}**")
                ->line($parcel->order->paidOnline()
                    ? 'It’s paid, so there’s nothing to pay the courier.'
                    : "Have **{$amount}** ready in cash for the courier."),
            SubOrderStatus::Delivered => $mail
                ->subject("Your parcel from {$store} is delivered")
                ->line($parcel->order->paidOnline()
                    ? "{$store} marked parcel {$parcel->number} as delivered. You paid {$amount} for it online."
                    : "{$store} marked parcel {$parcel->number} as delivered, paid {$amount} on delivery.")
                ->line($this->contactLine()),
            SubOrderStatus::Cancelled => $mail
                ->subject("{$store} cancelled parcel {$parcel->number}")
                ->line("{$store} can’t send this parcel. Their reason:")
                ->line("> {$parcel->cancel_reason}")
                ->line(($parcel->order->paidOnline()
                    ? "We’re refunding {$amount} for it to ".($parcel->order->payment?->refundTo() ?? 'the account you paid with').'. Refunds usually show within a few days.'
                    : 'You haven’t been charged, and there’s nothing to pay for it.')
                    .($this->othersStillComing() ? ' The rest of your order is still coming.' : '')),
            default => $mail,
        };

        $mail->line('In this parcel:');
        foreach ($parcel->items as $item) {
            $mail->line("- {$item->quantity} × {$item->product_name}");
        }

        return $mail
            ->action('See your order', route('account.orders.show', $parcel->order))
            ->salutation('The '.config('app.name').' team');
    }

    private function contactLine(): string
    {
        $store = $this->subOrder->store;
        $contact = collect([$store->contact_email, $store->contact_phone])->filter()->implode(' or ');

        $deadline = ProblemReport::reportDeadline($this->subOrder)?->timezone(config('app.timezone'))->format('F j');

        return 'Something wrong with it, or it never came? Report a problem from your order page'
            .($deadline ? " by {$deadline}" : '').'. '
            .($contact !== ''
                ? "You can also reach {$store->name} at {$contact}."
                : "You can also reach {$store->name} through their store page.");
    }

    private function othersStillComing(): bool
    {
        return $this->subOrder->order->subOrders
            ->contains(fn (SubOrder $other) => $other->id !== $this->subOrder->id && $other->status !== SubOrderStatus::Cancelled);
    }
}
