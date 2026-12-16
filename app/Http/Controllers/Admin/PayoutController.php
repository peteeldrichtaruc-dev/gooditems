<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Payouts\DecidePayout;
use App\Enums\PaymentMethod;
use App\Enums\PayoutStatus;
use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecidePayoutRequest;
use App\Models\ModerationLog;
use App\Models\Payout;
use App\Models\Settlement;
use App\Models\Store;
use App\Models\SubOrder;
use App\Support\Money;
use App\Support\StoreEarnings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Admins only: send stalls their money, then mark it paid, or decline. */
class PayoutController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Payout::class);

        $view = (string) $request->query('status');
        $status = PayoutStatus::tryFrom($view) ?? PayoutStatus::Requested;
        $counts = Payout::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $owing = $this->owing();
        $counts = [
            ...collect(PayoutStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($counts[$s->value] ?? 0)])->all(),
            'owed' => $owing->count(),
            'settlements' => Settlement::query()->counted()->count(),
        ];

        // Payouts in reverse: stores that owe us, and what they've paid.
        if ($view === 'owed' || $view === 'settlements') {
            $settlements = $view === 'settlements'
                ? Settlement::query()->with('store:id,name', 'recorder:id,name', 'voider:id,name')->latest('received_on')->latest('id')->paginate(20)->withQueryString()
                : null;

            return Inertia::render('Admin/Payouts/Index', [
                'status' => $view,
                'counts' => $counts,
                'payouts' => null,
                'owing' => $view === 'owed' ? $owing->values()->all() : [],
                'settlements' => $settlements ? [
                    ...$settlements->toArray(),
                    'data' => $settlements->getCollection()->map(fn (Settlement $x) => [
                        ...$x->row(staff: true),
                        'store' => ['id' => $x->store->id, 'name' => $x->store->name],
                    ])->all(),
                ] : null,
            ]);
        }

        $payouts = Payout::query()->with('store:id,name')
            ->where('status', $status)
            ->when($status === PayoutStatus::Requested, fn ($q) => $q->oldest(), fn ($q) => $q->latest('decided_at'))
            ->paginate(20)->withQueryString();

        return Inertia::render('Admin/Payouts/Index', [
            'status' => $status->value,
            'counts' => $counts,
            'owing' => [],
            'settlements' => null,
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

    /**
     * Stores whose balance is below zero, largest first. Only stores with a
     * delivered Cash on Delivery parcel can owe, so only those are worked out.
     *
     * @return Collection<int, array{id: int, name: string, owed_cents: int, settled_cents: int}>
     */
    private function owing(): Collection
    {
        $ids = SubOrder::query()
            ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
            ->where('orders.payment_method', PaymentMethod::CashOnDelivery->value)
            ->where('sub_orders.status', SubOrderStatus::Delivered->value)
            ->distinct()->pluck('sub_orders.store_id');

        return Store::query()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name'])
            ->map(fn (Store $store) => ['store' => $store, 'summary' => StoreEarnings::summary($store)])
            ->filter(fn ($x) => $x['summary']['balance_cents'] < 0)
            ->map(fn ($x) => [
                'id' => $x['store']->id,
                'name' => $x['store']->name,
                'owed_cents' => -$x['summary']['balance_cents'],
                'settled_cents' => $x['summary']['settled_cents'],
            ])
            ->sortByDesc('owed_cents')->values();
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
