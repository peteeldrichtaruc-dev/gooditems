<?php

namespace App\Http\Controllers\Vendor;

use App\Actions\Problems\ResolveProblem;
use App\Enums\ProblemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\ProblemNoteRequest;
use App\Http\Requests\Vendor\ProblemRefundRequest;
use App\Http\Requests\Vendor\ProblemReplacementRequest;
use App\Http\Requests\Vendor\ShipSubOrderRequest;
use App\Models\ProblemReport;
use App\Models\ProblemReportItem;
use App\Support\Money;
use App\Support\ProblemDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Problem reports on the stall's parcels: /vendor/problems. */
class ProblemController extends Controller
{
    private const TABS = [
        'open' => [ProblemStatus::Open],
        'returns' => [ProblemStatus::AwaitingReturn],
        'escalated' => [ProblemStatus::Escalated],
        'resolved' => [ProblemStatus::Resolved],
    ];

    public function index(Request $request): Response
    {
        $store = $request->user()->store;
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'open';

        $base = ProblemReport::query()->whereHas('subOrder', fn ($q) => $q->where('store_id', $store->id));
        $counts = (clone $base)->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $reports = (clone $base)
            ->whereIn('status', self::TABS[$tab])
            ->with('subOrder', 'items.orderItem')
            ->orderBy($tab === 'open' ? 'reply_due_at' : 'id', $tab === 'open' ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Vendor/Problems/Index', [
            'tab' => $tab,
            'reportDays' => ProblemReport::REPORT_DAYS,
            'replyDays' => ProblemReport::REPLY_DAYS,
            'counts' => collect(self::TABS)->map(fn (array $statuses) => collect($statuses)->sum(fn (ProblemStatus $s) => (int) ($counts[$s->value] ?? 0))),
            'reports' => $reports->through(fn (ProblemReport $r) => [
                'id' => $r->id,
                'reference' => $r->reference(),
                'parcel' => $r->subOrder->number,
                'reason' => $r->reason->label(),
                'wanted' => $r->wanted->label(),
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'items' => $r->items->map(fn (ProblemReportItem $i) => "{$i->quantity} × {$i->orderItem->product_name}")->implode(', '),
                'reply_due_at' => $r->status === ProblemStatus::Open ? $r->reply_due_at->timezone('Asia/Manila')->format('M j, g:i A') : null,
                'overdue' => $r->status === ProblemStatus::Open && $r->reply_due_at->isPast(),
                'created_at' => $r->created_at->timezone('Asia/Manila')->format('M j'),
            ]),
        ]);
    }

    public function show(Request $request, ProblemReport $problem): Response
    {
        Gate::authorize('viewAsStall', $problem);

        $details = ProblemDetails::for($problem, ProblemDetails::STALL);
        $canRespond = $request->user()->can('respond', $problem);
        $returned = $problem->return_received_at !== null;

        return Inertia::render('Vendor/Problems/Show', [
            'report' => $details,
            'can' => [
                // Before a return is asked for: every reply. Once the item is back: refund or replace.
                'respond' => $canRespond && $problem->status === ProblemStatus::Open,
                'settleReturn' => $canRespond && $problem->status === ProblemStatus::AwaitingReturn && $returned,
                'markReturned' => $canRespond && $problem->status === ProblemStatus::AwaitingReturn && ! $returned,
                // Staff decided on a replacement: the stall adds the courier and tracking.
                'shipReplacement' => $canRespond && $problem->replacementOwed(),
            ],
            'refundableItems' => Money::format($details['refundable']['items_cents']),
            'returnDays' => ProblemReport::RETURN_DAYS,
            'decisionNote' => $problem->decided_at ? $problem->decision_note : null,
            'couriers' => ShipSubOrderRequest::COURIERS,
        ]);
    }

    public function refund(ProblemRefundRequest $request, ProblemReport $problem, ResolveProblem $resolve): RedirectResponse
    {
        $resolve->refund($problem, $request->itemsCents(), $request->validated('method'), $request->validated('reference'), $request->validated('note'));

        return $this->done($problem, $problem->subOrder->order->paidOnline()
            ? 'Refund sent to PayMongo. We’ve emailed the shopper.'
            : 'Refund recorded. We’ve asked the shopper to confirm it arrived.');
    }

    public function replace(ProblemReplacementRequest $request, ProblemReport $problem, ResolveProblem $resolve): RedirectResponse
    {
        $resolve->replace($problem, $request->validated('courier'), $request->validated('tracking_number'), $request->validated('note'));

        return $this->done($problem, 'Replacement on its way. We’ve emailed the shopper the tracking number.');
    }

    public function askForReturn(ProblemNoteRequest $request, ProblemReport $problem, ResolveProblem $resolve): RedirectResponse
    {
        $resolve->askForReturn($problem, $request->validated('note'));

        return $this->done($problem, 'We’ve asked the shopper to send it back.');
    }

    public function received(Request $request, ProblemReport $problem, ResolveProblem $resolve): RedirectResponse
    {
        Gate::authorize('respond', $problem);
        $request->validate(['restock' => ['boolean']]);

        $resolve->markReturned($problem, $request->boolean('restock'));

        return $this->done($problem, $request->boolean('restock') ? 'Marked received and back in stock.' : 'Marked received.');
    }

    public function decline(ProblemNoteRequest $request, ProblemReport $problem, ResolveProblem $resolve): RedirectResponse
    {
        $resolve->decline($problem, $request->validated('note'));

        return $this->done($problem, 'Declined. The shopper can ask our team to look at it.');
    }

    private function done(ProblemReport $problem, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('vendor.problems.show', $problem);
    }
}
