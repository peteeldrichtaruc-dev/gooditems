<?php

use App\Actions\Users\ChangeRole;
use App\Actions\Users\SuspendUser;
use App\Enums\ModerationAction;
use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Http\Middleware\SignOutSuspendedUsers;
use App\Models\ModerationLog;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Notifications\AccountSuspended;
use App\Policies\UserPolicy;
use App\Support\ShippingDefaults;
use App\Support\Totp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 10, step 3: accounts and roles (admins only), and shipping defaults.
*/

const USER_REASON = 'Repeated abusive messages to sellers in reviews.';

describe('who can manage accounts', function () {
    it('is admins only', function () {
        $target = User::factory()->create();

        $this->get('/admin/users')->assertRedirect('/login');
        foreach ([User::factory()->create(), User::factory()->moderator()->create(), Store::factory()->approved()->create()->user] as $who) {
            $this->actingAs($who)->get('/admin/users')->assertForbidden();
            $this->actingAs($who)->get("/admin/users/{$target->id}")->assertForbidden();
            $this->actingAs($who)->put("/admin/users/{$target->id}/role", ['role' => 'admin'])->assertForbidden();
            $this->actingAs($who)->post("/admin/users/{$target->id}/suspend", ['reason' => USER_REASON])->assertForbidden();
        }
        expect($target->refresh()->role)->toBe(UserRole::User)->and($target->isSuspended())->toBeFalse();
    });

    it('lists, filters and searches accounts', function () {
        $admin = User::factory()->admin()->create(['name' => 'Ana Admin']);
        User::factory()->moderator()->create(['name' => 'Mo Derator']);
        User::factory()->create(['name' => 'Lia Mendoza', 'email' => 'lia@example.test']);
        User::factory()->create(['name' => 'Gone Away', 'suspended_at' => now(), 'suspension_reason' => USER_REASON]);
        Store::factory()->approved()->for(User::factory()->state(['name' => 'Sam Seller']))->create();

        $this->actingAs($admin)->get('/admin/users')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Users/Index')
                ->has('users.data', 5)
                ->where('counts', ['all' => 5, 'staff' => 2, 'sellers' => 1, 'suspended' => 1]));
        $this->actingAs($admin)->get('/admin/users?tab=staff')
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 2));
        $this->actingAs($admin)->get('/admin/users?tab=sellers')
            ->assertInertia(fn (Assert $page) => $page->where('users.data.0.name', 'Sam Seller'));
        $this->actingAs($admin)->get('/admin/users?q=lia@example')
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Lia Mendoza'));
    });
});

describe('changing roles', function () {
    it('lets an admin change someone’s role, logged', function (string $to) {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $this->actingAs($admin)->put("/admin/users/{$target->id}/role", ['role' => $to])
            ->assertRedirect()->assertInertiaFlash('toast.type', 'success');

        expect($target->refresh()->role)->toBe(UserRole::from($to));
        expect(ModerationLog::query()->sole())
            ->action->toBe(ModerationAction::RoleChanged)
            ->reason->toBe('From Customer to '.UserRole::from($to)->label().'.');
    })->with(['moderator', 'admin']);

    it('gives the new role its abilities once two-factor is on', function () {
        $target = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->put("/admin/users/{$target->id}/role", ['role' => 'moderator']);

        // Staff turn on two-factor sign-in before the staff area opens.
        $this->actingAs($target->refresh())->get('/admin')->assertRedirect(route('account.security.show'));

        $target->forceFill([
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($target->refresh())->get('/admin')->assertOk();
    });

    it('doesn’t let anyone change their own role', function () {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin)->put("/admin/users/{$admin->id}/role", ['role' => 'user'])->assertForbidden();
        $this->actingAs($admin)->get("/admin/users/{$admin->id}")
            ->assertInertia(fn (Assert $page) => $page->where('account.is_you', true)
                ->where('can', ['changeRole' => false, 'suspend' => false, 'reinstate' => false]));
    });

    it('never demotes or suspends the last active admin', function () {
        // Through the pages the acting admin is always another active admin,
        // so this guards races (two admins demoting each other at once).
        $only = User::factory()->admin()->create();
        User::factory()->admin()->create(['suspended_at' => now()]); // not active

        expect(UserPolicy::isLastAdmin($only))->toBeTrue()
            ->and(fn () => app(ChangeRole::class)($only, $only, UserRole::User))
            ->toThrow(ValidationException::class, 'is the only admin')
            ->and(fn () => app(SuspendUser::class)($only, $only, USER_REASON))
            ->toThrow(ValidationException::class);
        expect($only->refresh()->role)->toBe(UserRole::Admin)->and($only->isSuspended())->toBeFalse();

        $this->actingAs($only)->get("/admin/users/{$only->id}")
            ->assertInertia(fn (Assert $page) => $page->where('account.is_last_admin', true));
    });

    it('validates the role', function () {
        $target = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->put("/admin/users/{$target->id}/role", ['role' => 'owner'])
            ->assertSessionHasErrors(['role' => 'Choose Customer, Moderator or Admin.']);
    });
});

describe('suspending accounts', function () {
    beforeEach(fn () => Notification::fake());

    it('signs them out everywhere, blocks login, and suspends their store', function () {
        $admin = User::factory()->admin()->create();
        $store = Store::factory()->approved()->create();
        $target = $store->user;
        $target->forceFill(['remember_token' => 'old-token'])->save();
        DB::table('sessions')->insert(['id' => 'sess-1', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($admin)->post("/admin/users/{$target->id}/suspend", ['reason' => USER_REASON])
            ->assertRedirect()->assertInertiaFlash('toast.type', 'success');

        $target->refresh();
        expect($target->isSuspended())->toBeTrue()
            ->and($target->suspension_reason)->toBe(USER_REASON)
            ->and($target->remember_token)->not->toBe('old-token')
            ->and(DB::table('sessions')->where('user_id', $target->id)->exists())->toBeFalse()
            ->and($store->refresh()->status)->toBe(StoreStatus::Suspended)
            ->and($store->suspension_reason)->toBe(USER_REASON);
        expect(ModerationLog::query()->pluck('action')->all())
            ->toEqualCanonicalizing([ModerationAction::UserSuspended, ModerationAction::StoreSuspended]);
        Notification::assertSentTo($target, AccountSuspended::class, fn ($n) => $n->storeName === $store->name);
    });

    it('refuses their login with a plain message, but not a wrong password', function () {
        $target = User::factory()->create(['email' => 'gone@example.test', 'suspended_at' => now()]);

        $this->post('/login', ['email' => 'gone@example.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => SignOutSuspendedUsers::MESSAGE]);
        $this->assertGuest();

        $this->post('/login', ['email' => 'gone@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => trans('auth.failed')]);
    });

    it('signs out a session that was open when they were suspended', function () {
        $target = User::factory()->create();
        $this->actingAs($target)->get('/')->assertOk();
        $target->forceFill(['suspended_at' => now()])->save();

        $this->get('/account/orders')->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => SignOutSuspendedUsers::MESSAGE]);
        $this->assertGuest();
    });

    it('needs a reason', function (mixed $reason, string $message) {
        $target = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->post("/admin/users/{$target->id}/suspend", ['reason' => $reason])
            ->assertSessionHasErrors(['reason' => $message]);
        expect($target->refresh()->isSuspended())->toBeFalse();
    })->with([
        'missing' => ['', 'Say why. The person reads it in an email.'],
        'too short' => ['Rude.', 'Say a little more, at least 20 characters, so they know what happened.'],
    ]);

    it('never suspends yourself', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post("/admin/users/{$admin->id}/suspend", ['reason' => USER_REASON])->assertForbidden();
        expect($admin->refresh()->isSuspended())->toBeFalse();
    });

    it('can suspend another admin', function () {
        $other = User::factory()->admin()->create();

        $this->actingAs(User::factory()->admin()->create())->post("/admin/users/{$other->id}/suspend", ['reason' => USER_REASON])->assertRedirect();
        expect($other->refresh()->isSuspended())->toBeTrue();
    });

    it('reinstates an account without reopening its store', function () {
        $admin = User::factory()->admin()->create();
        $store = Store::factory()->suspended()->create();
        $target = $store->user;
        $target->forceFill(['suspended_at' => now(), 'suspension_reason' => USER_REASON])->save();

        $this->actingAs($admin)->post("/admin/users/{$target->id}/reinstate", ['note' => 'Agreed to the rules.'])->assertRedirect();

        expect($target->refresh()->isSuspended())->toBeFalse()
            ->and($store->refresh()->status)->toBe(StoreStatus::Suspended);
        expect(ModerationLog::query()->sole())->action->toBe(ModerationAction::UserReinstated);
        $this->post('/logout');
        $this->post('/login', ['email' => $target->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($target);
    });

    it('keeps account decisions out of moderators’ log', function () {
        $admin = User::factory()->admin()->create();
        ModerationLog::record($admin, ModerationAction::UserSuspended, User::factory()->create(), USER_REASON);
        ModerationLog::record($admin, ModerationAction::RoleChanged, User::factory()->create(), 'From Customer to Moderator.');

        $this->actingAs(User::factory()->moderator()->create())->get('/admin/log')
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 0));
        $this->actingAs($admin)->get('/admin/log?type=users')
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 2));
    });
});

describe('shipping defaults', function () {
    it('is admins only', function () {
        $this->actingAs(User::factory()->moderator()->create())
            ->put('/admin/settings/shipping', ['suggested' => '100', 'max' => '800'])->assertForbidden();
    });

    it('saves and logs the suggested fee and the maximum', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/settings/shipping', ['suggested' => '₱120', 'max' => '1,500'])
            ->assertRedirect()->assertInertiaFlash('toast.type', 'success');

        expect(ShippingDefaults::suggestedCents())->toBe(12000)
            ->and(ShippingDefaults::maxCents())->toBe(150000)
            ->and(ModerationLog::query()->sole()->reason)->toBe('Suggested fee none → ₱120.00; maximum ₱1,000.00 → ₱1,500.00.');

        $this->actingAs($admin)->get('/admin/settings')
            ->assertInertia(fn (Assert $page) => $page->where('shipping.suggested', '120.00')->where('shipping.max', '1500.00'));
    });

    it('validates the values', function (array $input, string $field, string $message) {
        $this->actingAs(User::factory()->admin()->create())->put('/admin/settings/shipping', $input)
            ->assertSessionHasErrors([$field => $message]);
    })->with([
        'no maximum' => [['suggested' => '', 'max' => ''], 'max', 'Enter the most a store may charge, like 1000.'],
        'maximum too high' => [['max' => '5000.01'], 'max', 'Keep the maximum at ₱5,000.00 or less.'],
        'suggested above max' => [['suggested' => '900', 'max' => '800'], 'suggested', 'The suggested fee can’t be more than the maximum.'],
        'not money' => [['suggested' => 'free', 'max' => '800'], 'suggested', 'Enter the fee in pesos, like 120 or 120.50, or leave it blank.'],
    ]);

    it('fills in an unset store fee and enforces the maximum', function () {
        Setting::put(ShippingDefaults::SUGGESTED, '9500');
        Setting::put(ShippingDefaults::MAX, '50000');
        $fresh = Store::factory()->approved()->create(['shipping_fee_cents' => null]);
        $set = Store::factory()->approved()->withShippingFee(12000)->create();

        $this->actingAs($fresh->user)->get('/vendor/store')
            ->assertInertia(fn (Assert $page) => $page->where('store.shipping_fee', '95.00')
                ->where('shipping', ['suggested' => true, 'max_label' => '₱500.00']));
        $this->actingAs($set->user)->get('/vendor/store')
            ->assertInertia(fn (Assert $page) => $page->where('store.shipping_fee', '120.00')->where('shipping.suggested', false));

        $this->actingAs($set->user)->put('/vendor/store', [
            ...$set->only(['name', 'tagline', 'description', 'contact_email', 'contact_phone', 'address_street',
                'address_barangay', 'address_city', 'address_province', 'address_region', 'address_postal_code']),
            'shipping_fee' => '600',
        ])->assertSessionHasErrors(['shipping_fee' => 'Keep the shipping fee at ₱500.00 or less. Write to us if your items need more.']);
    });
});
