<?php

namespace App\Notifications;

use App\Models\ProblemReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the shopper: their report is in, and when the stall has to reply. */
class ProblemReceived extends Notification implements ShouldQueue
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
        $report = $this->report->loadMissing('subOrder.store');
        $store = $report->subOrder->store->name;
        $due = $report->reply_due_at->timezone(config('app.timezone'))->format('F j');

        return (new MailMessage)
            ->subject("We’ve sent your problem to {$store}")
            ->greeting("Hi {$notifiable->name},")
            ->line("{$store} has your report about parcel {$report->subOrder->number} ({$report->reason->label()}) and has until **{$due}** to reply.")
            ->line('If they don’t reply in time, or you can’t agree, the '.config('app.name').' team steps in. We’ll email you at each step.')
            ->line("Your reference: {$report->reference()}")
            ->action('See your report', route('account.problems.show', $report))
            ->salutation('The '.config('app.name').' team');
    }
}
