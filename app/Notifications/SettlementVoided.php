<?php

namespace App\Notifications;

use App\Models\Settlement;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SettlementVoided extends Notification implements ShouldQueue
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

        return (new MailMessage)
            ->subject("We corrected a {$amount} payment record")
            ->greeting("Hi {$notifiable->name},")
            ->line("We recorded {$amount} (reference {$this->settlement->reference}) as received from you, but that was a mistake, so it no longer counts on your earnings page.")
            ->line("Our note: {$this->settlement->void_reason}")
            ->line('If you did send this payment, reply to this email with the receipt and we’ll sort it out.')
            ->action('See your earnings', route('vendor.earnings.index'))
            ->salutation("The {$app} team");
    }
}
