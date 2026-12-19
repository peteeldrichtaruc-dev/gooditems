<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Signed-in devices: the browsers signed in to an account, and signing out the
| others with the password. Tests run on the array session driver, so the rows
| written here stand in for other browsers. The list needs the database driver,
| so each test switches to it.
*/

const WINDOWS_CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36';
const IPHONE_SAFARI = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

beforeEach(fn () => config(['session.driver' => 'database']));

function signedInElsewhere(User $user, string $sessionId, string $userAgent = WINDOWS_CHROME): void
{
    DB::table('sessions')->insert([
        'id' => $sessionId,
        'user_id' => $user->id,
        'ip_address' => '203.0.113.7',
        'user_agent' => $userAgent,
        'payload' => '',
        'last_activity' => time(),
    ]);
}

it('asks guests to sign in', function () {
    $this->get(route('account.devices.index'))->assertRedirect(route('login'));
    $this->delete(route('account.devices.destroy-others'), ['password' => 'password'])
        ->assertRedirect(route('login'));
});

it('lists the browsers signed in to the account, named by device', function () {
    $user = User::factory()->create();
    signedInElsewhere($user, 'phone-session', IPHONE_SAFARI);

    $this->actingAs($user)
        ->get(route('account.devices.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Account/Devices/Index')
            ->where('supported', true)
            ->has('devices', 1)
            ->where('devices.0.device', 'Safari on iOS')
            ->where('devices.0.mobile', true)
            ->where('devices.0.ip', '203.0.113.7')
            ->where('devices.0.current', false));
});

it('does not list another account’s browsers', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    signedInElsewhere($stranger, 'stranger-session');

    $this->actingAs($user)
        ->get(route('account.devices.index'))
        ->assertInertia(fn (Assert $page) => $page->has('devices', 0));
});

it('signs out the other devices once the password is confirmed', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);
    signedInElsewhere($user, 'laptop-session');
    signedInElsewhere($user, 'tablet-session');
    $stranger = User::factory()->create();
    signedInElsewhere($stranger, 'stranger-session');
    $rememberBefore = $user->remember_token;

    $this->actingAs($user)
        ->delete(route('account.devices.destroy-others'), ['password' => 'password'])
        ->assertRedirect(route('account.devices.index'))
        ->assertSessionHas('status', 'Signed out of 2 other devices.');

    // This browser's own session row is written by the request and must survive.
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1);
    expect(DB::table('sessions')->whereIn('id', ['laptop-session', 'tablet-session'])->exists())->toBeFalse();
    expect(DB::table('sessions')->where('id', 'stranger-session')->exists())->toBeTrue();
    expect($user->fresh()->remember_token)->not->toBe($rememberBefore);
});

it('keeps every session when the password is wrong', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);
    signedInElsewhere($user, 'laptop-session');
    $rememberBefore = $user->remember_token;

    $this->actingAs($user)
        ->delete(route('account.devices.destroy-others'), ['password' => 'not-the-password'])
        ->assertSessionHasErrors('password');

    expect(DB::table('sessions')->where('id', 'laptop-session')->exists())->toBeTrue();
    expect($user->fresh()->remember_token)->toBe($rememberBefore);
});

it('asks for the password before signing anything out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->delete(route('account.devices.destroy-others'), [])
        ->assertSessionHasErrors('password');
});
