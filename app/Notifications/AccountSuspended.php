<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountSuspended extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $reason, public ?string $storeName = null)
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

        $mail = (new MailMessage)
            ->subject("Your {$app} account is suspended")
            ->greeting("Hi {$notifiable->name},")
            ->line("We’ve suspended your {$app} account, so you can’t sign in for now. Here’s why:")
            ->line("> {$this->reason}");

        if ($this->storeName) {
            $mail->line("{$this->storeName} is suspended too: its products are hidden and no new orders come in.");
        }

        return $mail
            ->line('If you think this is a mistake, reply to this email and our team will look again.')
            ->salutation("The {$app} team");
    }
}
