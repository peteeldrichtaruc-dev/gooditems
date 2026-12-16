<?php

namespace App\Notifications;

use App\Support\Legal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** Tells an account that a legal document changes on a given date (legal:announce). */
class LegalDocumentChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $document, public string $effective) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = config('app.name');
        $title = Legal::DOCUMENTS[$this->document];
        $date = Carbon::parse($this->effective, config('app.timezone'))->format('F j, Y');
        $summary = Legal::document($this->document)['summary'];

        return (new MailMessage)
            ->subject("Our {$title} changes on {$date}")
            ->greeting("Hi {$notifiable->name},")
            ->line("We've updated the {$title} for {$app}. The new version takes effect on **{$date}**.")
            ->line($summary)
            ->action("Read the {$title}", route('legal.'.$this->document))
            ->line("If you keep using {$app} after {$date}, the new version applies. If you don't agree, you can delete your account from your profile before then.")
            ->salutation("The {$app} team");
    }
}
