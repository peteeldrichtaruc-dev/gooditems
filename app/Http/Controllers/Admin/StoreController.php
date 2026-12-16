<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Stores\ReinstateStore;
use App\Actions\Stores\ReviewStore;
use App\Actions\Stores\SuspendStore;
use App\Enums\ModerationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReinstateStoreRequest;
use App\Http\Requests\Admin\RejectStoreRequest;
use App\Http\Requests\Admin\SuspendStoreRequest;
use App\Models\ModerationLog;
use App\Models\Settlement;
use App\Models\Store;
use App\Support\CodLimit;
use App\Support\Commission;
use App\Support\StoreEarnings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Store applications for staff: a queue by status, one application in full,
 * and the approve / reject decisions.
 */
class StoreController extends Controller
{
    public const STATUSES = ['pending', 'approved', 'rejected', 'suspended'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Store::class);

        $status = $request->validate([
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ])['status'] ?? 'pending';

        $stores = Store::query()
            ->with('user:id,name,email')
            ->where('status', $status)
            // The queue is first come, first served; decided ones show the latest first.
            ->when($status === 'pending',
                fn ($query) => $query->oldest('submitted_at'),
                fn ($query) => $query->latest('reviewed_at'))
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Stores/Index', [
            'status' => $status,
            'counts' => collect(self::STATUSES)->mapWithKeys(fn (string $s) => [$s => 0])
                ->merge(Store::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'))
                ->map(fn ($n) => (int) $n),
            'stores' => [
                ...$stores->toArray(),
                'data' => $stores->getCollection()->map(fn (Store $store) => [
                    'id' => $store->id,
                    'name' => $store->name,
                    'tagline' => $store->tagline,
                    'town' => $store->town(),
                    'owner' => $store->user->name,
                    'status' => $store->status->value,
                    'status_label' => $store->status->label(),
                    'stall_number' => $store->stall_number,
                    'submitted_at' => $store->submitted_at?->toIso8601String(),
                    'reviewed_at' => $store->reviewed_at?->toIso8601String(),
                ])->all(),
            ],
        ]);
    }

    public function show(Request $request, Store $store): Response
    {
        Gate::authorize('view', $store);

        $store->load('user:id,name,email,created_at');

        $history = ModerationLog::query()
            ->whereMorphedTo('subject', $store)
            ->when(! $request->user()->can('manage-platform'), fn ($q) => $q->whereIn('action', ModerationAction::forModerators()))
            ->with('actor:id,name')
            ->latest('created_at')
            ->latest('id')
            ->get()
            ->map(fn (ModerationLog $log) => [
                'id' => $log->id,
                'action' => $log->action->value,
                'action_label' => $log->action->label(),
                'actor' => $log->actor?->name ?? 'A former staff member',
                'reason' => $log->reason,
                'at' => $log->created_at->toIso8601String(),
            ]);

        return Inertia::render('Admin/Stores/Show', [
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'tagline' => $store->tagline,
                'description' => $store->description,
                'logo_url' => $store->logoUrl(400),
                'banner_url' => $store->bannerUrl(1600),
                'contact_email' => $store->contact_email,
                'contact_phone' => $store->contact_phone,
                'address' => [
                    'street' => $store->address_street,
                    'barangay' => $store->address_barangay,
                    'city' => $store->address_city,
                    'province' => $store->address_province,
                    'region' => $store->address_region,
                    'postal_code' => $store->address_postal_code,
                ],
                'status' => $store->status->value,
                'status_label' => $store->status->label(),
                'stall_number' => $store->stall_number,
                'rejection_reason' => $store->rejection_reason,
                'suspension_reason' => $store->suspension_reason,
                'suspended_at' => $store->suspended_at?->toIso8601String(),
                'submitted_at' => $store->submitted_at?->toIso8601String(),
                'reviewed_at' => $store->reviewed_at?->toIso8601String(),
                'owner' => [
                    'name' => $store->user->name,
                    'email' => $store->user->email,
                    'joined_at' => $store->user->created_at->toIso8601String(),
                ],
            ],
            'history' => $history,
            // What the store owes and the settlements against it: admins only, never sent to moderators.
            'money' => $request->user()->can('viewAny', Settlement::class) ? [
                'owed_cents' => max(0, -($summary = StoreEarnings::summary($store))['balance_cents']),
                'balance_cents' => $summary['balance_cents'],
                'settled_cents' => $summary['settled_cents'],
                'methods' => Settlement::METHODS,
                'limit_cents' => CodLimit::cents(),
                'accepts_cod' => $store->accepts_cod,
                'cod_blocked' => CodLimit::blocks($store),
                'settlements' => $store->settlements()->with('recorder:id,name', 'voider:id,name')->latest('received_on')->latest('id')->limit(20)->get()
                    ->map(fn (Settlement $s) => $s->row(staff: true)),
            ] : null,
            'commission' => [
                'override' => $store->commission_bps === null ? '' : rtrim(Commission::percent($store->commission_bps), '%'),
                'effective' => Commission::percent(Commission::bpsFor($store)),
                'platform' => Commission::percent(Commission::platformBps()),
            ],
            'can' => [
                'review' => $request->user()->can('review', $store),
                'suspend' => $request->user()->can('suspend', $store),
                'reinstate' => $request->user()->can('reinstate', $store),
                'manageCommission' => $request->user()->can('manage-platform'),
            ],
        ]);
    }

    public function approve(Request $request, Store $store, ReviewStore $review): RedirectResponse
    {
        Gate::authorize('review', $store);

        $store = $review->approve($store, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Approved {$store->name} as stall {$store->stall_number}. We emailed the owner."]);

        return to_route('admin.stores.index');
    }

    public function reject(RejectStoreRequest $request, Store $store, ReviewStore $review): RedirectResponse
    {
        $store = $review->reject($store, $request->user(), $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Sent {$store->name} back with your reason. We emailed the owner."]);

        return to_route('admin.stores.index');
    }

    public function suspend(SuspendStoreRequest $request, Store $store, SuspendStore $suspend): RedirectResponse
    {
        $store = $suspend($store, $request->user(), $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Suspended {$store->name}. Its products are hidden and we emailed the owner."]);

        return to_route('admin.stores.show', $store);
    }

    public function reinstate(ReinstateStoreRequest $request, Store $store, ReinstateStore $reinstate): RedirectResponse
    {
        $store = $reinstate($store, $request->user(), $request->validated('note'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$store->name} is open again. We emailed the owner."]);

        return to_route('admin.stores.show', $store);
    }
}
