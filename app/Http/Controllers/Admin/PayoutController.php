<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Payouts\DecidePayout;
use App\Enums\PayoutStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecidePayoutRequest;
use App\Models\ModerationLog;
use App\Models\Payout;
use App\Support\Money;
use App\Support\StoreEarnings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Admins only: send stalls their money, then mark it paid, or decline. */
class PayoutController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Payout::class);

        $status = PayoutStatus::tryFrom((string) $request->query('status')) ?? PayoutStatus::Requested;
        $counts = Payout::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $payouts = Payout::query()->with('store:id,name')
            ->where('status', $status)
            ->when($status === PayoutStatus::Requested, fn ($q) => $q->oldest(), fn ($q) => $q->latest('decided_at'))
            ->paginate(20)->withQueryString();

        return Inertia::render('Admin/Payouts/Index', [
            'status' => $status->value,
            'counts' => collect(PayoutStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($counts[$s->value] ?? 0)]),
            'payouts' => [
                ...$payouts->toArray(),
                'data' => $payouts->getCollection()->map(fn (Payout $payout) => [
                    'id' => $payout->id,
                    'store' => $payout->store->name,
                    'amount_cents' => $payout->amount_cents,
                    'account' => $payout->accountLabel(),
                    'requested_at' => $payout->created_at->toIso8601String(),
                    'decided_at' => $payout->decided_at?->toIso8601String(),
                ])->all(),
            ],
        ]);
    }

    public function show(Payout $payout): Response
    {
        Gate::authorize('view', $payout);
        $payout->load('store.user', 'decider');
        $store = $payout->store;

        return Inertia::render('Admin/Payouts/Show', [
            'payout' => [
                'id' => $payout->id,
                'status' => $payout->status->value,
                'status_label' => $payout->status->label(),
                'amount_cents' => $payout->amount_cents,
                'requested_at' => $payout->created_at->toIso8601String(),
                'decided_at' => $payout->decided_at?->toIso8601String(),
                'decided_by' => $payout->decider?->name,
                'reference' => $payout->reference,
                'decline_reason' => $payout->decline_reason,
                // Shown in full only here, and only while it still has to be sent.
                'account' => [
                    'type' => $payout->account_type,
                    'provider' => $payout->account_provider,
                    'name' => $payout->account_name,
                    'number' => $payout->status === PayoutStatus::Requested ? $payout->fullNumber() : $payout->accountLabel(),
                ],
            ],
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'owner' => $store->user?->name,
                'email' => $store->user?->email,
            ],
            'earnings' => StoreEarnings::summary($store),
            'history' => ModerationLog::query()->with('actor:id,name')
                ->whereMorphedTo('subject', $payout)->latest('id')->get()
                ->map(fn (ModerationLog $log) => [
                    'id' => $log->id,
                    'actor' => $log->actor?->name ?? 'A former staff member',
                    'action' => $log->action->label(),
                    'reason' => $log->reason,
                    'at' => $log->created_at->toIso8601String(),
                ]),
            'can' => ['decide' => $payout->status === PayoutStatus::Requested],
        ]);
    }

    public function paid(DecidePayoutRequest $request, Payout $payout, DecidePayout $decide): RedirectResponse
    {
        $decide->paid($payout, $request->user(), $request->validated('reference'));
        Inertia::flash('toast', ['type' => 'success', 'message' => Money::format($payout->amount_cents)." to {$payout->store->name} marked paid. They’ve been emailed."]);

        return redirect()->route('admin.payouts.index');
    }

    public function decline(DecidePayoutRequest $request, Payout $payout, DecidePayout $decide): RedirectResponse
    {
        $decide->decline($payout, $request->user(), $request->validated('reason'));
        Inertia::flash('toast', ['type' => 'success', 'message' => "Payout declined. {$payout->store->name} has been emailed the reason."]);

        return redirect()->route('admin.payouts.index');
    }
}
