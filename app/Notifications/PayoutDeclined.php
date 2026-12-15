<?php

namespace App\Notifications;

use App\Models\Payout;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PayoutDeclined extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Payout $payout)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = config('app.name');
        $amount = Money::format($this->payout->amount_cents);

        return (new MailMessage)
            ->subject("We couldn’t send your {$amount} payout")
            ->greeting("Hi {$notifiable->name},")
            ->line("We didn’t send your {$amount} payout to {$this->payout->accountLabel()}. Here’s why:")
            ->line("> {$this->payout->decline_reason}")
            ->line('The money is back in your balance. Fix what’s needed, then ask for the payout again.')
            ->action('See your earnings', route('vendor.earnings.index'))
            ->salutation("The {$app} team");
    }
}
