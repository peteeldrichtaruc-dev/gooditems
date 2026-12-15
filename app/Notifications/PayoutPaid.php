<?php

namespace App\Notifications;

use App\Models\Payout;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PayoutPaid extends Notification implements ShouldQueue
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
            ->subject("We sent your {$amount} payout")
            ->greeting("Hi {$notifiable->name},")
            ->line("We sent {$amount} to {$this->payout->accountLabel()} ({$this->payout->account_name}).")
            ->line("Reference number: **{$this->payout->reference}**. Banks can take a day to show it; GCash is usually right away.")
            ->action('See your earnings', route('vendor.earnings.index'))
            ->salutation("The {$app} team");
    }
}
