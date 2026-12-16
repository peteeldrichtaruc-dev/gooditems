<?php

namespace App\Actions\Problems;

use App\Enums\ModerationAction;
use App\Enums\ProblemResolution;
use App\Enums\ProblemStatus;
use App\Jobs\SendRefund;
use App\Models\ModerationLog;
use App\Models\ProblemReport;
use App\Models\Product;
use App\Models\Refund;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\ProblemDecidedForStall;
use App\Notifications\ProblemUpdated;
use App\Support\Commission;
use App\Support\Money;
use App\Support\Refundable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Everything a stall can do with a problem report: refund all or part of the
 * parcel, send a replacement, ask for the item back (then mark it received),
 * or decline. The report and its parcel are locked for each step, the state is
 * checked again, and every amount is worked out here from the parcel, never
 * taken from the form.
 */
class ResolveProblem
{
    /**
     * A full refund ($itemsCents null: everything still refundable, shipping
     * included) or a partial one ($itemsCents of the items, no shipping).
     * Online orders go back through PayMongo; on Cash on Delivery orders the
     * stall has sent it and gives the method and reference.
     */
    public function refund(ProblemReport $report, ?int $itemsCents, ?string $method, ?string $reference, ?string $note): ProblemReport
    {
        return $this->step($report, function (ProblemReport $locked, SubOrder $parcel) use ($itemsCents, $method, $reference, $note) {
            $this->mustBeAbleToSettle($locked);

            $full = $this->refundWhatsLeft($locked, $parcel, $itemsCents, $method, $reference, fromPlatform: false);

            $this->settle($locked, $full ? ProblemResolution::Refunded : ProblemResolution::PartiallyRefunded, $note);
            $locked->stall_response ??= $full ? 'refund' : 'partial_refund';

            return $full ? ProblemUpdated::REFUNDED : ProblemUpdated::PARTLY_REFUNDED;
        });
    }

    /**
     * Staff decide an escalated report; final in the app. A refund is sent by
     * Gooditems (PayMongo, or GCash or bank on Cash on Delivery) and comes off
     * the stall's balance. When the shopper said a stall's refund never came,
     * a refund decision cancels that refund and a decline confirms it.
     *
     * @param  'refund'|'partial_refund'|'replacement'|'decline'  $decision
     */
    public function decide(ProblemReport $report, User $staff, string $decision, ?int $itemsCents, ?string $method, ?string $reference, string $reason): ProblemReport
    {
        return $this->step($report, function (ProblemReport $locked, SubOrder $parcel) use ($staff, $decision, $itemsCents, $method, $reference, $reason) {
            if ($locked->status !== ProblemStatus::Escalated) {
                $this->refuse($locked);
            }

            $disputed = $locked->refunds()->whereNotNull('disputed_at')->whereNull('confirmed_at')->where('status', '!=', 'failed');
            if (in_array($decision, ['refund', 'partial_refund'], true)) {
                $disputed->update(['status' => 'failed']);
            } else {
                $disputed->update(['confirmed_at' => now()]);
            }

            $resolution = match ($decision) {
                'refund', 'partial_refund' => $this->refundWhatsLeft($locked, $parcel, $decision === 'refund' ? null : $itemsCents, $method, $reference, fromPlatform: true)
                    ? ProblemResolution::Refunded : ProblemResolution::PartiallyRefunded,
                'replacement' => ProblemResolution::Replaced,
                default => ProblemResolution::Declined,
            };

            $locked->forceFill([
                'status' => ProblemStatus::Resolved,
                'resolution' => $resolution,
                'resolved_at' => now(),
                'decided_by' => $staff->id,
                'decision_note' => $reason,
                'decided_at' => now(),
            ]);

            ModerationLog::record($staff, ModerationAction::ProblemDecided, $locked, $resolution->label().': '.$reason);
            $parcel->loadMissing('store.user');
            $parcel->store->user?->notify(new ProblemDecidedForStall($locked));

            return ProblemUpdated::DECIDED;
        });
    }

    /** The shopper disagrees with the stall's answer: it goes to staff. */
    public function escalateByShopper(ProblemReport $report, string $note): bool
    {
        return app(EscalateProblem::class)($report, EscalateProblem::SHOPPER, fn (ProblemReport $r) => $r->canBeEscalated(), $note);
    }

    /** The shopper got a Cash on Delivery refund. */
    public function confirmRefund(ProblemReport $report, Refund $refund): void
    {
        DB::transaction(function () use ($report, $refund) {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            if ($locked->problem_report_id !== $report->id || ! $locked->awaitsConfirmation()) {
                throw ValidationException::withMessages(['refund' => 'This refund is already settled. Reload to see what changed.']);
            }
            $locked->forceFill(['confirmed_at' => now()])->save();
        });
    }

    /** The shopper says a stall's Cash on Delivery refund never came: staff look into it. */
    public function disputeRefund(ProblemReport $report, Refund $refund): void
    {
        DB::transaction(function () use ($report, $refund) {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            if ($locked->problem_report_id !== $report->id || ! $locked->awaitsConfirmation() || $locked->from_platform) {
                throw ValidationException::withMessages(['refund' => 'This refund is already settled. Reload to see what changed.']);
            }
            $locked->forceFill(['disputed_at' => now()])->save();

            app(EscalateProblem::class)($report, EscalateProblem::REFUND_NOT_RECEIVED, fn (ProblemReport $r) => $r->status !== ProblemStatus::Escalated);
        });
    }

    /**
     * Refunds all that's left ($itemsCents null) or part of the items. Returns
     * whether it was a full refund.
     */
    private function refundWhatsLeft(ProblemReport $report, SubOrder $parcel, ?int $itemsCents, ?string $method, ?string $reference, bool $fromPlatform): bool
    {
        $left = Refundable::for($parcel);
        if ($left['total_cents'] === 0) {
            throw ValidationException::withMessages(['amount' => 'This parcel is already refunded in full.']);
        }

        $full = $itemsCents === null || ($itemsCents >= $left['items_cents'] && $left['shipping_cents'] === 0);
        if (! $full && ($itemsCents < 1 || $itemsCents > $left['items_cents'])) {
            throw ValidationException::withMessages(['amount' => 'Enter up to '.Money::format($left['items_cents']).', what’s left of the items.']);
        }

        $this->issueRefund($report, $parcel, $full ? $left['items_cents'] : $itemsCents, $full ? $left['shipping_cents'] : 0, $full, $method, $reference, $fromPlatform);

        return $full;
    }

    /** Send the reported items again. Takes them from stock; refused when there isn't enough. */
    public function replace(ProblemReport $report, string $courier, string $tracking, ?string $note): ProblemReport
    {
        return $this->step($report, function (ProblemReport $locked) use ($courier, $tracking, $note) {
            // Staff decided on a replacement: the stall only adds the tracking.
            $ordered = $locked->replacementOwed();
            if (! $ordered) {
                $this->mustBeAbleToSettle($locked);
            }

            foreach ($locked->items()->with('orderItem')->get() as $line) {
                $product = $line->orderItem->product_id ? Product::query()->lockForUpdate()->find($line->orderItem->product_id) : null;
                if (! $product || $product->stock < $line->quantity) {
                    throw ValidationException::withMessages([
                        'courier' => "There isn’t enough {$line->orderItem->product_name} in stock for a replacement. Refund it instead.",
                    ]);
                }
                $product->decrement('stock', $line->quantity);
            }

            $locked->forceFill([
                'replacement_courier' => $courier,
                'replacement_tracking' => $tracking,
                'replacement_shipped_at' => now(),
            ]);
            if (! $ordered) {
                $locked->stall_response ??= 'replacement';
                $this->settle($locked, ProblemResolution::Replaced, $note);
            }

            return ProblemUpdated::REPLACED;
        });
    }

    /** Ask for the item back first; the stall arranges and pays for the return. */
    public function askForReturn(ProblemReport $report, string $instructions): ProblemReport
    {
        return $this->step($report, function (ProblemReport $locked) use ($instructions) {
            $this->mustBeOpen($locked);

            $locked->forceFill([
                'status' => ProblemStatus::AwaitingReturn,
                'stall_response' => 'return',
                'stall_note' => $instructions,
                'responded_at' => now(),
                'return_requested_at' => now(),
            ]);

            return ProblemUpdated::RETURN_REQUESTED;
        });
    }

    /** The returned item arrived; optionally put it back in stock. */
    public function markReturned(ProblemReport $report, bool $restock): ProblemReport
    {
        return $this->step($report, function (ProblemReport $locked) use ($restock) {
            if ($locked->status !== ProblemStatus::AwaitingReturn || $locked->return_received_at !== null) {
                $this->refuse($locked);
            }

            if ($restock) {
                foreach ($locked->items()->with('orderItem')->get() as $line) {
                    if ($line->orderItem->product_id) {
                        Product::query()->whereKey($line->orderItem->product_id)->increment('stock', $line->quantity);
                    }
                }
            }

            $locked->forceFill(['return_received_at' => now(), 'return_restocked' => $restock]);

            return null; // the shopper hears when it's refunded or replaced
        });
    }

    public function decline(ProblemReport $report, string $reason): ProblemReport
    {
        return $this->step($report, function (ProblemReport $locked) use ($reason) {
            $this->mustBeOpen($locked);

            $locked->forceFill(['stall_response' => 'decline', 'stall_note' => $reason, 'responded_at' => now()]);
            $this->settle($locked, ProblemResolution::Declined, null);

            return ProblemUpdated::DECLINED;
        });
    }

    /**
     * Records a refund. Online: queued to PayMongo once the step commits.
     * Commission on the refunded items comes back to the stall in proportion,
     * all of what's left on a full refund, never more than the parcel paid.
     */
    private function issueRefund(ProblemReport $report, SubOrder $parcel, int $items, int $shipping, bool $full, ?string $method, ?string $reference, bool $fromPlatform): Refund
    {
        $returnedSoFar = (int) $parcel->refunds()->where('status', '!=', 'failed')->sum('commission_returned_cents');
        $commissionLeft = max(0, $parcel->commission_cents - $returnedSoFar);
        $commission = $full ? $commissionLeft : min($commissionLeft, Commission::of($items, $parcel->commission_bps));

        $online = $parcel->order->paidOnline();
        $refund = new Refund([
            'sub_order_id' => $parcel->id,
            'problem_report_id' => $report->id,
            'amount_cents' => $items + $shipping,
            'items_cents' => $items,
            'shipping_cents' => $shipping,
            'commission_returned_cents' => $commission,
            'reason' => Refund::PROBLEM_REPORTED,
            'method' => $online ? Refund::METHOD_PAYMONGO : $method,
            'from_platform' => $online || $fromPlatform,
            'reference' => $online ? null : $reference,
            'status' => $online ? 'pending' : 'sent',
        ]);
        $refund->payment()->associate($online ? $parcel->order->payment : null);
        $refund->save();

        if ($online) {
            SendRefund::dispatch($refund)->afterCommit();
        }

        return $refund;
    }

    /**
     * @param  callable(ProblemReport, SubOrder): ?string  $change  returns the shopper email to send, if any
     */
    private function step(ProblemReport $report, callable $change): ProblemReport
    {
        return DB::transaction(function () use ($report, $change) {
            $locked = ProblemReport::query()->lockForUpdate()->findOrFail($report->id);
            $parcel = SubOrder::query()->with('order.payment', 'order.user')->lockForUpdate()->findOrFail($locked->sub_order_id);
            $locked->setRelation('subOrder', $parcel);

            $email = $change($locked, $parcel);
            $locked->save();

            if ($email !== null) {
                $parcel->order->user?->notify(new ProblemUpdated($locked, $email));
            }

            return $locked;
        });
    }

    private function settle(ProblemReport $report, ProblemResolution $resolution, ?string $note): void
    {
        $report->forceFill([
            'status' => ProblemStatus::Resolved,
            'resolution' => $resolution,
            'resolved_at' => now(),
            'responded_at' => $report->responded_at ?? now(),
            'stall_note' => $note ?? $report->stall_note,
        ]);
    }

    /** Open, or waiting for a return that has arrived. */
    private function mustBeAbleToSettle(ProblemReport $report): void
    {
        $returned = $report->status === ProblemStatus::AwaitingReturn && $report->return_received_at !== null;
        if ($report->status !== ProblemStatus::Open && ! $returned) {
            $this->refuse($report);
        }
    }

    private function mustBeOpen(ProblemReport $report): void
    {
        if ($report->status !== ProblemStatus::Open) {
            $this->refuse($report);
        }
    }

    private function refuse(ProblemReport $report): never
    {
        throw ValidationException::withMessages([
            'status' => "This report is already “{$report->status->label()}”. Reload to see what changed.",
        ]);
    }
}
