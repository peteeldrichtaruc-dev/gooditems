<?php

namespace App\Notifications;

use App\Enums\ProblemResolution;
use App\Models\ProblemReport;
use App\Models\Refund;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the shopper: their problem report moved on. */
class ProblemUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public const REFUNDED = 'refunded';

    public const PARTLY_REFUNDED = 'partly_refunded';

    public const REPLACED = 'replaced';

    public const RETURN_REQUESTED = 'return_requested';

    public const DECLINED = 'declined';

    public const ESCALATED = 'escalated';

    public const DECIDED = 'decided';

    public function __construct(public ProblemReport $report, public string $event)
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
        $report = $this->report->fresh(['subOrder.store', 'subOrder.order']);
        $store = $report->subOrder->store->name;
        $parcel = $report->subOrder->number;
        $refund = $report->refunds()->latest('id')->first();

        $mail = (new MailMessage)->greeting("Hi {$notifiable->name},");

        match ($this->event) {
            self::REFUNDED, self::PARTLY_REFUNDED => $mail
                ->subject(($this->event === self::REFUNDED ? 'Refunded: ' : 'Partly refunded: ')."parcel {$parcel} from {$store}")
                ->line($this->refundLine($report, $refund)),
            self::REPLACED => $mail
                ->subject("{$store} is sending a replacement")
                ->line("{$store} sent a replacement for parcel {$parcel} with **{$report->replacement_courier}**.")
                ->line("Tracking number: **{$report->replacement_tracking}**. There’s nothing to pay."),
            self::RETURN_REQUESTED => $mail
                ->subject("{$store} would like the item back first")
                ->line("{$store} asked for the item back before they refund or replace it. Return shipping is free for you: they arrange the pickup or pay for it. Their instructions:")
                ->line("> {$report->stall_note}"),
            self::DECLINED => $mail
                ->subject("{$store} declined your report on parcel {$parcel}")
                ->line("{$store} won’t refund or replace it. Their reason:")
                ->line("> {$report->stall_note}")
                ->line('If you disagree, ask our team to look at it from your report page within '.ProblemReport::ESCALATE_DAYS.' days. We’ll look at what you both sent and decide.'),
            self::ESCALATED => $mail
                ->subject("Our team is looking at your report on parcel {$parcel}")
                ->line(match ($report->escalation_reason) {
                    'return_overdue' => "{$store} hasn’t confirmed getting the item back, so the ".config('app.name').' team is taking over.',
                    'shopper' => 'You asked us to look at it, so the '.config('app.name').' team is taking over.',
                    'refund_not_received' => 'You told us the refund never arrived, so the '.config('app.name').' team is looking into it.',
                    default => "{$store} didn’t reply in time, so the ".config('app.name').' team is taking over.',
                })
                ->line('We’ll look at what you and the stall sent and email you our decision.'),
            self::DECIDED => $this->decision($mail, $report, $refund),
            default => $mail,
        };

        if ($report->stall_note && in_array($this->event, [self::REFUNDED, self::PARTLY_REFUNDED, self::REPLACED], true)) {
            $mail->line("{$store} added:")->line("> {$report->stall_note}");
        }

        return $mail
            ->line("Your reference: {$report->reference()}")
            ->action('See your report', route('account.problems.show', $report))
            ->salutation('The '.config('app.name').' team');
    }

    private function decision(MailMessage $mail, ProblemReport $report, ?Refund $refund): MailMessage
    {
        $team = 'The '.config('app.name').' team';
        $mail->subject("Our decision on parcel {$report->subOrder->number}");

        match ($report->resolution) {
            ProblemResolution::Refunded, ProblemResolution::PartiallyRefunded => $mail->line($refund?->method === Refund::METHOD_PAYMONGO
                ? $this->refundLine($report, $refund)
                : "{$team} sent you **".Money::format($refund?->amount_cents ?? 0)."** to your {$report->refundAccountLabel()} (reference {$refund?->reference})."),
            ProblemResolution::Replaced => $mail->line("{$team} decided you get a replacement. {$report->subOrder->store->name} will send it, and we’ll email you the tracking number."),
            default => $mail->line("{$team} looked at what you and the stall sent and decided no refund or replacement is due."),
        };

        return $mail->line('Why:')->line("> {$report->decision_note}")->line('This decision is final in the app. It doesn’t limit your rights under Philippine consumer law.');
    }

    private function refundLine(ProblemReport $report, ?Refund $refund): string
    {
        $amount = Money::format($refund?->amount_cents ?? 0);

        if ($refund?->method === Refund::METHOD_PAYMONGO) {
            $to = $report->subOrder->order->payment?->refundTo() ?? 'the account you paid with';

            return "We’re refunding **{$amount}** to {$to}. Refunds usually show within 5 to 10 banking days.";
        }

        return "{$report->subOrder->store->name} sent **{$amount}** to your {$report->refundAccountLabel()} (reference {$refund?->reference}). "
            .'Confirm on your report when it arrives. If you don’t, we’ll count it as received after '.ProblemReport::CONFIRM_DAYS.' days; if it never comes, tell us there.';
    }
}
