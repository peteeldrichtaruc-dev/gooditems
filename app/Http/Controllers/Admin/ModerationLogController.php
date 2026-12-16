<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationAction;
use App\Http\Controllers\Controller;
use App\Models\ModerationLog;
use App\Models\Payout;
use App\Models\ProblemReport;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Settlement;
use App\Models\Store;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ModerationLogController extends Controller
{
    /**
     * Every staff decision, newest first, filtered by kind and by who made it.
     * Money decisions (commission, payouts) only reach admins.
     */
    public function __invoke(Request $request): Response
    {
        Gate::authorize('access-admin');

        $admin = $request->user()->can('manage-platform');
        $groups = $admin ? ['stores', 'products', 'reviews', 'problems', 'users', 'money'] : ['stores', 'products', 'reviews', 'problems'];

        $filters = $request->validate([
            'type' => ['nullable', Rule::in($groups)],
            'staff' => ['nullable', 'integer'],
        ]);
        $type = $filters['type'] ?? null;
        $staffId = $filters['staff'] ?? null;

        $allowed = $admin ? ModerationAction::cases() : ModerationAction::forModerators();
        $actions = $type ? ModerationAction::inGroup($type) : $allowed;

        $logs = ModerationLog::query()
            ->whereIn('action', $actions)
            ->when($staffId, fn ($q) => $q->where('actor_id', $staffId))
            ->with([
                'actor:id,name',
                'subject' => fn (MorphTo $morph) => $morph->morphWith([
                    Product::class => ['store:id,name'],
                    Review::class => ['product:id,name,slug'],
                    Payout::class => ['store:id,name'],
                    Settlement::class => ['store:id,name'],
                    ProblemReport::class => ['subOrder.store:id,name'],
                ]),
            ])
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (ModerationLog $log) => [
                'id' => $log->id,
                'action' => $log->action->value,
                'action_label' => $log->action->label(),
                'group' => $log->action->group(),
                'actor' => $log->actor?->name ?? 'A former staff member',
                'reason' => $log->reason,
                'at' => $log->created_at->toIso8601String(),
                'subject' => $this->subject($log),
            ]);

        $staff = User::query()
            ->whereIn('id', ModerationLog::query()->whereIn('action', $allowed)->select('actor_id'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name]);

        return Inertia::render('Admin/Log', [
            'logs' => $logs,
            'filters' => ['type' => $type, 'staff' => $staffId],
            'types' => collect($groups)->map(fn ($g) => ['key' => $g, 'label' => match ($g) {
                'stores' => 'Stores', 'products' => 'Products', 'reviews' => 'Reviews', 'problems' => 'Problems', 'users' => 'Accounts', 'money' => 'Money and settings',
            }])->values(),
            'staff' => $staff,
        ]);
    }

    /** What the decision was about: a name and, where staff can open it, a link. */
    private function subject(ModerationLog $log): array
    {
        $s = $log->subject;

        return match (true) {
            $s instanceof Store => ['label' => $s->name, 'detail' => null, 'href' => route('admin.stores.show', $s)],
            $s instanceof Product => ['label' => $s->name, 'detail' => $s->store?->name, 'href' => null],
            $s instanceof Review => ['label' => "{$s->rating}-star rating", 'detail' => $s->product?->name, 'href' => null],
            $s instanceof Payout => ['label' => Money::format($s->amount_cents).' payout', 'detail' => $s->store?->name, 'href' => route('admin.payouts.show', $s)],
            $s instanceof ProblemReport => ['label' => 'Problem '.$s->reference(), 'detail' => $s->subOrder?->store?->name, 'href' => route('admin.problems.show', $s)],
            $s instanceof Settlement => ['label' => Money::format($s->amount_cents).' settlement', 'detail' => $s->store?->name, 'href' => $s->store ? route('admin.stores.show', $s->store).'#money-owed' : null],
            $s instanceof Setting => ['label' => 'Platform settings', 'detail' => null, 'href' => route('admin.settings.edit')],
            $s instanceof User => ['label' => $s->name, 'detail' => $s->email, 'href' => route('admin.users.show', $s)],
            default => ['label' => 'Something since deleted', 'detail' => null, 'href' => null],
        };
    }
}
