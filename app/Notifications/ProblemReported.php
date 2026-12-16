<?php

namespace App\Notifications;

use App\Models\ProblemReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the stall: a shopper reported a problem with a parcel. Reply within REPLY_DAYS. */
class ProblemReported extends Notification implements ShouldQueue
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
        $report = $this->report->loadMissing('subOrder', 'items.orderItem');
        $parcel = $report->subOrder;
        $due = $report->reply_due_at->timezone(config('app.timezone'))->format('F j, g:i A');

        $mail = (new MailMessage)
            ->subject("Problem reported on parcel {$parcel->number}: reply by {$due}")
            ->greeting("Hi {$notifiable->name},")
            ->line("A shopper reported a problem with parcel {$parcel->number}: **{$report->reason->label()}**. They’d like **".mb_strtolower($report->wanted->label()).'**.')
            ->line("> {$report->note}")
            ->line('About:');

        foreach ($report->items as $item) {
            $mail->line("- {$item->quantity} × {$item->orderItem->product_name}");
        }

        return $mail
            ->line("Please reply by **{$due}**: refund, replace, ask for the item back, or explain why not. If there’s no reply by then, the ".config('app.name').' team takes over.')
            ->action('See the order', route('vendor.orders.show', $parcel->number))
            ->salutation('The '.config('app.name').' team');
    }
}
