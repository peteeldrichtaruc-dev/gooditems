<?php

namespace App\Notifications;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StoreReinstated extends Notification implements ShouldQueue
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
            ->subject("{$this->store->name} is open again")
            ->greeting("Hi {$notifiable->name},")
            ->line("{$this->store->name} is back on {$app}. Your published products are visible to shoppers again, and your seller dashboard is open.")
            ->action('Your seller dashboard', route('vendor.dashboard'))
            ->salutation("The {$app} team");
    }
}
