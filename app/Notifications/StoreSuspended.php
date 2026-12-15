<?php

namespace App\Notifications;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StoreSuspended extends Notification implements ShouldQueue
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
            ->subject("{$this->store->name} is suspended")
            ->greeting("Hi {$notifiable->name},")
            ->line("We’ve suspended {$this->store->name}. Your products are hidden from shoppers and no new orders can come in. Here’s why:")
            ->line("> {$this->store->suspension_reason}")
            ->line('You can still pack, ship or cancel the orders shoppers already placed, from your seller orders.')
            ->action('Your orders', route('vendor.orders.index'))
            ->line('If you think this is a mistake, reply to this email and our team will look again.')
            ->salutation("The {$app} team");
    }
}
