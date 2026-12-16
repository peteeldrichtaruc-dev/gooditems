<?php

namespace App\Notifications;

use App\Models\ProblemReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the stall: a report on one of its parcels went to the Gooditems team. */
class ProblemEscalatedToStall extends Notification implements ShouldQueue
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
        $report = $this->report->fresh('subOrder');
        $why = match ($report->escalation_reason) {
            'stall_no_reply' => 'there was no reply within '.ProblemReport::REPLY_DAYS.' days',
            'return_overdue' => 'the returned item wasn’t marked received within '.ProblemReport::RETURN_DAYS.' days',
            'refund_not_received' => 'the shopper says your refund never arrived',
            default => 'the shopper asked us to look at it',
        };

        return (new MailMessage)
            ->subject("Problem on parcel {$report->subOrder->number} went to the ".config('app.name').' team')
            ->greeting("Hi {$notifiable->name},")
            ->line("The report on parcel {$report->subOrder->number} is now with our team, because {$why}.")
            ->line('We’ll look at what both sides sent and decide. Our decision settles it, and we’ll email you what to do.')
            ->action('See the report', route('vendor.problems.show', $report))
            ->salutation('The '.config('app.name').' team');
    }
}
