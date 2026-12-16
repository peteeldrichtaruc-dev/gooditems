<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Problems\ResolveProblem;
use App\Enums\ModerationAction;
use App\Enums\ProblemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecideProblemRequest;
use App\Models\ModerationLog;
use App\Models\ProblemReport;
use App\Models\ProblemReportItem;
use App\Support\Money;
use App\Support\ProblemDetails;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Problem reports for moderators and admins: /admin/problems. Escalated ones are decided here. */
class ProblemController extends Controller
{
    private const TABS = [
        'escalated' => [ProblemStatus::Escalated],
        'open' => [ProblemStatus::Open, ProblemStatus::AwaitingReturn],
        'resolved' => [ProblemStatus::Resolved],
    ];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAsStaff', ProblemReport::class);
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'escalated';
        $counts = ProblemReport::query()->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $reports = ProblemReport::query()
            ->whereIn('status', self::TABS[$tab])
            ->with('subOrder.store', 'items.orderItem')
            // Escalated: the longest waiting first. Otherwise newest first.
            ->when($tab === 'escalated', fn ($q) => $q->orderBy('escalated_at'), fn ($q) => $q->orderByDesc('id'))
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Problems/Index', [
            'tab' => $tab,
            'counts' => collect(self::TABS)->map(fn (array $statuses) => collect($statuses)->sum(fn (ProblemStatus $s) => (int) ($counts[$s->value] ?? 0))),
            'reports' => $reports->through(fn (ProblemReport $r) => [
                'id' => $r->id,
                'reference' => $r->reference(),
                'parcel' => $r->subOrder->number,
                'store' => $r->subOrder->store->name,
                'reason' => $r->reason->label(),
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'resolution_label' => $r->resolution?->label(),
                'items' => $r->items->map(fn (ProblemReportItem $i) => "{$i->quantity} × {$i->orderItem->product_name}")->implode(', '),
                'total_cents' => $r->subOrder->total_cents,
                // How long it has waited for staff, or when it was reported.
                'waiting' => $r->escalated_at && $r->status === ProblemStatus::Escalated ? $r->escalated_at->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE) : null,
                'created_at' => $r->created_at->timezone('Asia/Manila')->format('M j'),
            ]),
        ]);
    }

    public function show(Request $request, ProblemReport $problem): Response
    {
        Gate::authorize('viewAsStaff', ProblemReport::class);
        $problem->load('user:id,name,email', 'subOrder.store', 'decidedBy:id,name');
        $details = ProblemDetails::for($problem, ProblemDetails::STAFF);

        return Inertia::render('Admin/Problems/Show', [
            'report' => $details,
            'shopper' => $problem->user ? ['name' => $problem->user->name, 'email' => $problem->user->email] : null,
            'store' => ['name' => $problem->subOrder->store->name, 'id' => $problem->subOrder->store->id],
            'decision' => $problem->decided_at ? [
                'by' => $problem->decidedBy?->name ?? 'A former staff member',
                'at' => $problem->decided_at->timezone('Asia/Manila')->format('F j, g:i A'),
                'note' => $problem->decision_note,
                'resolution_label' => $problem->resolution?->label(),
            ] : null,
            'can' => ['decide' => $request->user()->can('decide', $problem)],
            'refundableItems' => Money::format($details['refundable']['items_cents']),
            'log' => ModerationLog::query()->where('action', ModerationAction::ProblemDecided)
                ->whereMorphedTo('subject', $problem)->with('actor:id,name')->latest('id')->get()
                ->map(fn (ModerationLog $l) => [
                    'id' => $l->id,
                    'actor' => $l->actor?->name ?? 'A former staff member',
                    'reason' => $l->reason,
                    'at' => $l->created_at->timezone('Asia/Manila')->format('F j, g:i A'),
                ]),
        ]);
    }

    public function decide(DecideProblemRequest $request, ProblemReport $problem, ResolveProblem $resolve): RedirectResponse
    {
        $resolve->decide(
            $problem, $request->user(), $request->validated('decision'), $request->itemsCents(),
            $request->validated('method'), $request->validated('reference'), $request->validated('reason'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Decided. We’ve emailed the shopper and the stall.']);

        return to_route('admin.problems.show', $problem);
    }
}
