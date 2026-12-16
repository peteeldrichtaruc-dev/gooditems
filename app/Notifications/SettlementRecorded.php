<?php

namespace App\Notifications;

use App\Models\Settlement;
use App\Support\Money;
use App\Support\StoreEarnings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SettlementRecorded extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Settlement $settlement)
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
        $amount = Money::format($this->settlement->amount_cents);
        $balance = StoreEarnings::summary($this->settlement->store)['balance_cents'];

        return (new MailMessage)
            ->subject("We received your {$amount}")
            ->greeting("Hi {$notifiable->name},")
            ->line("Thank you. We received {$amount} by {$this->settlement->methodLabel()} (reference **{$this->settlement->reference}**) and it’s on your earnings page.")
            ->line($balance < 0
                ? 'You still owe '.Money::format(-$balance).'.'
                : 'You don’t owe anything now.')
            ->action('See your earnings', route('vendor.earnings.index'))
            ->salutation("The {$app} team");
    }
}
