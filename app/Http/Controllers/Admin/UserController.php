<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\ChangeRole;
use App\Actions\Users\ReinstateUser;
use App\Actions\Users\SuspendUser;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeRoleRequest;
use App\Http\Requests\Admin\ReinstateUserRequest;
use App\Http\Requests\Admin\SuspendUserRequest;
use App\Models\ModerationLog;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public const TABS = ['all', 'staff', 'sellers', 'suspended'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', Rule::in(self::TABS)],
        ]);
        $q = trim($filters['q'] ?? '');
        $tab = $filters['tab'] ?? 'all';

        $scope = fn (string $t) => fn ($query) => match ($t) {
            'staff' => $query->whereIn('role', [UserRole::Moderator, UserRole::Admin]),
            'sellers' => $query->whereHas('store'),
            'suspended' => $query->whereNotNull('suspended_at'),
            default => $query,
        };

        $users = User::query()
            ->tap($scope($tab))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->with('store:id,user_id,name,status')
            ->latest('created_at')->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role->value,
                'role_label' => $u->role->label(),
                'store' => $u->store ? ['name' => $u->store->name, 'status_label' => $u->store->status->label()] : null,
                'suspended' => $u->isSuspended(),
                'joined_at' => $u->created_at->toIso8601String(),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => ['q' => $q, 'tab' => $tab],
            'counts' => collect(self::TABS)->mapWithKeys(fn ($t) => [$t => User::query()->tap($scope($t))->count()]),
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        Gate::authorize('view', $user);

        $user->load('store:id,user_id,name,status');
        $me = $request->user();

        return Inertia::render('Admin/Users/Show', [
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified' => $user->email_verified_at !== null,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'joined_at' => $user->created_at->toIso8601String(),
                'orders' => $user->orders()->count(),
                'store' => $user->store ? [
                    'id' => $user->store->id,
                    'name' => $user->store->name,
                    'status_label' => $user->store->status->label(),
                ] : null,
                'suspended_at' => $user->suspended_at?->toIso8601String(),
                'suspension_reason' => $user->suspension_reason,
                'is_you' => $me->is($user),
                'is_last_admin' => UserPolicy::isLastAdmin($user),
            ],
            'roles' => collect(UserRole::cases())->map(fn (UserRole $r) => ['value' => $r->value, 'label' => $r->label()]),
            'history' => ModerationLog::query()->whereMorphedTo('subject', $user)->with('actor:id,name')
                ->latest('created_at')->latest('id')->get()
                ->map(fn (ModerationLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action->value,
                    'action_label' => $log->action->label(),
                    'actor' => $log->actor?->name ?? 'A former staff member',
                    'reason' => $log->reason,
                    'at' => $log->created_at->toIso8601String(),
                ]),
            'can' => [
                'changeRole' => $me->can('changeRole', $user),
                'suspend' => $me->can('suspend', $user),
                'reinstate' => $me->can('reinstate', $user),
            ],
        ]);
    }

    public function role(ChangeRoleRequest $request, User $user, ChangeRole $change): RedirectResponse
    {
        $user = $change($user, $request->user(), $request->role());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} is now {$user->role->label()}."]);

        return back();
    }

    public function suspend(SuspendUserRequest $request, User $user, SuspendUser $suspend): RedirectResponse
    {
        $user = $suspend($user, $request->user(), $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Suspended {$user->name}. They’re signed out and we emailed them."]);

        return back();
    }

    public function reinstate(ReinstateUserRequest $request, User $user, ReinstateUser $reinstate): RedirectResponse
    {
        $user = $reinstate($user, $request->user(), $request->validated('note'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} can sign in again."]);

        return back();
    }
}
