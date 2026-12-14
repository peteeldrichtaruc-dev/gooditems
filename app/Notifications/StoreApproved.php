<?php

namespace App\Notifications;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StoreApproved extends Notification implements ShouldQueue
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
            ->subject("{$this->store->name} is approved")
            ->greeting("Good news, {$notifiable->name}.")
            ->line("Our team approved {$this->store->name}. You have stall {$this->store->stall_number} at {$app}.")
            ->line('Next, set your shipping fee and list your first products. Shoppers can find your store once it has products.')
            ->action('See your store', route('sell.application'))
            ->salutation("The {$app} team");
    }
}
