<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Chunk 0: roles, staff gates, the /admin area and the abilities shared with
| every page. Vendors (store owners) arrive in chunk 1.
*/

describe('roles', function () {
    it('makes every new registration a customer', function () {
        $this->post(route('register'), [
            'name' => 'Lia Mendoza',
            'email' => 'lia@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        expect(User::where('email', 'lia@example.com')->sole()->role)->toBe(UserRole::User);
    });

    it('ignores a role sent with the registration form', function () {
        $this->post(route('register'), [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        expect(User::where('email', 'sneaky@example.com')->sole()->role)->toBe(UserRole::User);
    });

    it('ignores a role sent with a profile update', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'admin',
        ]);

        expect($user->fresh()->role)->toBe(UserRole::User);
    });
});

describe('staff gates', function () {
    it('grants each role exactly its staff abilities', function (string $state, bool $accessAdmin, bool $managePlatform) {
        $user = $state === 'user' ? User::factory()->create() : User::factory()->{$state}()->create();

        expect(Gate::forUser($user)->allows('access-admin'))->toBe($accessAdmin)
            ->and(Gate::forUser($user)->allows('manage-platform'))->toBe($managePlatform);
    })->with([
        'user' => ['user', false, false],
        'moderator' => ['moderator', true, false],
        'admin' => ['admin', true, true],
    ]);
});

describe('/admin', function () {
    it('sends guests to log in', function () {
        $this->get(route('admin.overview'))->assertRedirect(route('login'));
    });

    it('is forbidden to customers', function () {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.overview'))
            ->assertForbidden();
    });

    it('opens for staff with the abilities for their role', function (string $state, bool $managePlatform) {
        $this->actingAs(User::factory()->{$state}()->create())
            ->get(route('admin.overview'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Overview')
                ->where('auth.can.accessAdmin', true)
                ->where('auth.can.managePlatform', $managePlatform));
    })->with([
        'moderator' => ['moderator', false],
        'admin' => ['admin', true],
    ]);
});

describe('shared auth props', function () {
    it('shares no user and no abilities with guests', function () {
        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user', null)
                ->where('auth.can', ['accessAdmin' => false, 'managePlatform' => false, 'reviewStores' => false, 'viewOrders' => false, 'accessVendor' => false, 'fulfilOrders' => false]));
    });

    it('shares an explicit user array, never the model', function () {
        $user = User::factory()->moderator()->create(['name' => 'Paolo Santos']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('auth.user', fn (Assert $shared) => $shared
                    ->where('id', $user->id)
                    ->where('name', 'Paolo Santos')
                    ->where('email', $user->email)
                    ->has('email_verified_at')
                    ->where('role_label', 'Moderator'))
                ->where('auth.can', ['accessAdmin' => true, 'managePlatform' => false, 'reviewStores' => true, 'viewOrders' => true, 'accessVendor' => false, 'fulfilOrders' => false]));
    });
});
