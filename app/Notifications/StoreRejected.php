<?php

namespace App\Notifications;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StoreRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Store $store)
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

        return (new MailMessage)
            ->subject("We couldn’t approve {$this->store->name} yet")
            ->greeting("Hi {$notifiable->name},")
            ->line("Thanks for applying to sell on {$app}. We couldn’t approve {$this->store->name} yet. Here’s what our team said:")
            ->line($this->store->rejection_reason)
            ->line('You can fix your application and send it again. It goes back into review.')
            ->action('Fix your application', route('sell.application.edit'))
            ->salutation("The {$app} team");
    }
}
