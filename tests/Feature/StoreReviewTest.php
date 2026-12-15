<?php

use App\Actions\Stores\ReviewStore;
use App\Enums\ModerationAction;
use App\Enums\StoreStatus;
use App\Models\ModerationLog;
use App\Models\Store;
use App\Models\User;
use App\Notifications\StoreApproved;
use App\Notifications\StoreRejected;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 1, step 2: staff review store applications in /admin (approve with the
| next stall number, or send back with a reason), every decision is logged,
| and the owner is emailed.
*/

beforeEach(fn () => Notification::fake());

dataset('staff', [
    'moderator' => fn () => User::factory()->moderator()->create(),
    'admin' => fn () => User::factory()->admin()->create(),
]);

const REJECT_REASON = 'Add a description of what you make yourselves and where.';

describe('access', function () {
    it('sends guests to log in', function () {
        $store = Store::factory()->create();

        $this->get('/admin/stores')->assertRedirect('/login');
        $this->get("/admin/stores/{$store->id}")->assertRedirect('/login');
        $this->post("/admin/stores/{$store->id}/approve")->assertRedirect('/login');
    });

    it('is closed to customers and sellers', function (Closure $who) {
        $user = $who();
        $store = Store::factory()->create();

        $this->actingAs($user)->get('/admin/stores')->assertForbidden();
        $this->actingAs($user)->get("/admin/stores/{$store->id}")->assertForbidden();
        $this->actingAs($user)->post("/admin/stores/{$store->id}/approve")->assertForbidden();
        $this->actingAs($user)->post("/admin/stores/{$store->id}/reject", ['reason' => REJECT_REASON])->assertForbidden();

        expect($store->fresh()->status)->toBe(StoreStatus::Pending);
    })->with([
        'customer' => [fn () => User::factory()->create()],
        'seller' => [fn () => Store::factory()->approved()->create()->user],
    ]);

    it('shows the Stores navigation only to staff', function (Closure $who, bool $sees) {
        $this->actingAs($who())->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.reviewStores', $sees));
    })->with([
        'customer' => [fn () => User::factory()->create(), false],
        'moderator' => [fn () => User::factory()->moderator()->create(), true],
        'admin' => [fn () => User::factory()->admin()->create(), true],
    ]);

    it('counts applications in review inside /admin only', function () {
        Store::factory()->count(2)->create();
        Store::factory()->approved()->create();
        $staff = User::factory()->moderator()->create();

        $this->actingAs($staff)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->where('adminCounts.pendingStores', 2));
        $this->actingAs($staff)->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('adminCounts', null));
    });
});

describe('the queue', function () {
    it('lists applications in review, oldest first', function (User $staff) {
        $newer = Store::factory()->create(['submitted_at' => now()->subDay()]);
        $older = Store::factory()->create(['submitted_at' => now()->subDays(3)]);
        Store::factory()->approved()->create();

        $this->actingAs($staff)->get('/admin/stores')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Stores/Index')
                ->where('status', 'pending')
                ->where('counts', ['pending' => 2, 'approved' => 1, 'rejected' => 0, 'suspended' => 0])
                ->has('stores.data', 2)
                ->where('stores.data.0.id', $older->id)
                ->where('stores.data.1.id', $newer->id)
                ->where('stores.data.0.owner', $older->user->name)
                ->missing('stores.data.0.contact_email')
                ->missing('stores.data.0.address_street'));
    })->with('staff');

    it('filters by status', function () {
        $approved = Store::factory()->approved()->create();
        Store::factory()->create();

        $this->actingAs(User::factory()->moderator()->create())
            ->get('/admin/stores?status=approved')
            ->assertInertia(fn (Assert $page) => $page
                ->where('status', 'approved')
                ->has('stores.data', 1)
                ->where('stores.data.0.stall_number', $approved->stall_number));
    });

    it('opens one application in full', function (User $staff) {
        $store = Store::factory()->create();

        $this->actingAs($staff)->get("/admin/stores/{$store->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Stores/Show')
                ->where('store.name', $store->name)
                ->where('store.owner.email', $store->user->email)
                ->where('store.address.city', $store->address_city)
                ->where('can.review', true)
                ->where('history', []));
    })->with('staff');

    it('offers no decision once one is made', function () {
        $store = Store::factory()->approved()->create();

        $this->actingAs(User::factory()->moderator()->create())
            ->get("/admin/stores/{$store->id}")
            ->assertInertia(fn (Assert $page) => $page->where('can.review', false));
    });
});

describe('approving', function () {
    it('approves with the next stall number, logs it and emails the owner', function (User $staff) {
        Store::factory()->approved()->create(['stall_number' => 41]);
        $store = Store::factory()->create();

        $this->actingAs($staff)->post("/admin/stores/{$store->id}/approve")
            ->assertRedirect(route('admin.stores.index'))
            ->assertInertiaFlash('toast.message', "Approved {$store->name} as stall 42. We emailed the owner.");

        $store->refresh();
        expect($store->status)->toBe(StoreStatus::Approved)
            ->and($store->stall_number)->toBe(42)
            ->and($store->reviewed_at)->not->toBeNull();

        $log = ModerationLog::sole();
        expect($log->action)->toBe(ModerationAction::StoreApproved)
            ->and($log->actor_id)->toBe($staff->id)
            ->and($log->subject->is($store))->toBeTrue()
            ->and($log->reason)->toBeNull();

        Notification::assertSentTo($store->user, StoreApproved::class);
    })->with('staff');

    it('gives each approval its own stall number', function () {
        $staff = User::factory()->moderator()->create();
        [$first, $second] = Store::factory()->count(2)->create();

        $this->actingAs($staff)->post("/admin/stores/{$first->id}/approve");
        $this->actingAs($staff)->post("/admin/stores/{$second->id}/approve");

        expect([$first->fresh()->stall_number, $second->fresh()->stall_number])->toBe([1, 2]);
    });

    it('refuses a store that is not in review', function (string $state) {
        $store = Store::factory()->{$state}()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/stores/{$store->id}/approve")
            ->assertForbidden();

        expect(ModerationLog::count())->toBe(0);
        Notification::assertNothingSent();
    })->with(['approved', 'rejected', 'suspended']);

    it('refuses a second decision made at the same time', function () {
        $store = Store::factory()->create();
        $stale = Store::find($store->id);
        Store::whereKey($store->id)->update(['status' => StoreStatus::Rejected]);

        expect(fn () => app(ReviewStore::class)->approve($stale, User::factory()->moderator()->create()))
            ->toThrow(ValidationException::class);
        expect(ModerationLog::count())->toBe(0);
    });

    it('shows the owner their approval', function () {
        $store = Store::factory()->create();
        $this->actingAs(User::factory()->moderator()->create())->post("/admin/stores/{$store->id}/approve");

        $this->actingAs($store->user)->get('/sell/application')
            ->assertInertia(fn (Assert $page) => $page
                ->where('application.status', 'approved')
                ->where('can.edit', false));
    });
});

describe('sending back', function () {
    it('rejects with a reason, logs it and emails the owner', function (User $staff) {
        $store = Store::factory()->create();

        $this->actingAs($staff)->post("/admin/stores/{$store->id}/reject", ['reason' => REJECT_REASON])
            ->assertRedirect(route('admin.stores.index'))
            ->assertInertiaFlash('toast.message', "Sent {$store->name} back with your reason. We emailed the owner.");

        $store->refresh();
        expect($store->status)->toBe(StoreStatus::Rejected)
            ->and($store->rejection_reason)->toBe(REJECT_REASON)
            ->and($store->stall_number)->toBeNull();

        expect(ModerationLog::sole())
            ->action->toBe(ModerationAction::StoreRejected)
            ->reason->toBe(REJECT_REASON)
            ->actor_id->toBe($staff->id);

        Notification::assertSentTo($store->user, StoreRejected::class);
    })->with('staff');

    it('needs a reason the seller can act on', function (string $reason, string $message) {
        $store = Store::factory()->create();

        $this->actingAs(User::factory()->moderator()->create())
            ->from("/admin/stores/{$store->id}")
            ->post("/admin/stores/{$store->id}/reject", ['reason' => $reason])
            ->assertSessionHasErrors(['reason' => $message]);

        expect($store->fresh()->status)->toBe(StoreStatus::Pending);
        Notification::assertNothingSent();
    })->with([
        'none' => ['', 'Tell the seller why, so they can fix it and apply again.'],
        'too short' => ['No.', 'Say a little more, at least 20 characters, so the seller knows what to change.'],
    ]);

    it('refuses a store that is not in review', function () {
        $store = Store::factory()->approved()->create();

        $this->actingAs(User::factory()->moderator()->create())
            ->post("/admin/stores/{$store->id}/reject", ['reason' => REJECT_REASON])
            ->assertForbidden();
    });

    it('keeps the history of decisions on the store', function () {
        $staff = User::factory()->moderator()->create(['name' => 'Paolo Santos']);
        $store = Store::factory()->create();

        $this->actingAs($staff)->post("/admin/stores/{$store->id}/reject", ['reason' => REJECT_REASON]);
        $this->actingAs($store->user)->put('/sell/application', [
            ...$store->only(['name', 'slug', 'tagline', 'description', 'contact_email', 'contact_phone',
                'address_street', 'address_barangay', 'address_city', 'address_province', 'address_region', 'address_postal_code']),
        ])->assertSessionHasNoErrors();
        $this->actingAs($staff)->post("/admin/stores/{$store->id}/approve");

        $this->actingAs($staff)->get("/admin/stores/{$store->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->has('history', 2)
                ->where('history.0.action', 'store.approved')
                ->where('history.1.action', 'store.rejected')
                ->where('history.1.reason', REJECT_REASON)
                ->where('history.1.actor', 'Paolo Santos'));
    });
});

describe('emails', function () {
    it('tells the owner their stall number', function () {
        $store = Store::factory()->approved()->create(['name' => 'Kape Bukid', 'stall_number' => 12]);

        $mail = (new StoreApproved($store))->toMail($store->user);

        expect($mail->subject)->toBe('Kape Bukid is approved')
            ->and(implode(' ', $mail->introLines))->toContain('stall 12');
    });

    it('quotes the reason and links to the fix', function () {
        $store = Store::factory()->rejected(REJECT_REASON)->create(['name' => 'Island Finds PH']);

        $mail = (new StoreRejected($store))->toMail($store->user);

        expect($mail->subject)->toBe('We couldn’t approve Island Finds PH yet')
            ->and($mail->introLines)->toContain(REJECT_REASON)
            ->and($mail->actionUrl)->toBe(route('sell.application.edit'));
    });

    it('queues the emails until the decision is saved', function () {
        $store = Store::factory()->create();

        expect(new StoreApproved($store))->toBeInstanceOf(ShouldQueue::class)
            ->and((new StoreApproved($store))->afterCommit)->toBeTrue();
    });
});
