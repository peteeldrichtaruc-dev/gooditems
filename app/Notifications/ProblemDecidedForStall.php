<?php

namespace App\Notifications;

use App\Enums\ProblemResolution;
use App\Models\ProblemReport;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the stall: staff decided a report on one of its parcels. */
class ProblemDecidedForStall extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ProblemReport $report)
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
        $report = $this->report->fresh(['subOrder', 'refunds']);
        $parcel = $report->subOrder->number;
        $team = 'The '.config('app.name').' team';
        $refund = $report->refunds->where('from_platform', true)->where('status', '!=', 'failed')->sortByDesc('id')->first();

        $mail = (new MailMessage)
            ->subject("Decision on the problem with parcel {$parcel}")
            ->greeting("Hi {$notifiable->name},");

        match ($report->resolution) {
            ProblemResolution::Refunded, ProblemResolution::PartiallyRefunded => $mail
                ->line("{$team} refunded the shopper **".Money::format($refund?->amount_cents ?? 0).'** for this parcel.')
                ->line('It comes off your earnings, and the commission on it comes back to you, as with any refund.'),
            ProblemResolution::Replaced => $mail
                ->line("{$team} decided the shopper gets a replacement. Please send the same items again and add the courier and tracking number on the report.")
                ->action('Add the replacement’s tracking', route('vendor.problems.show', $report)),
            default => $mail->line("{$team} decided no refund or replacement is due."),
        };

        return $mail
            ->line('Why:')
            ->line("> {$report->decision_note}")
            ->line('This decision is final in the app.')
            ->salutation($team);
    }
}
