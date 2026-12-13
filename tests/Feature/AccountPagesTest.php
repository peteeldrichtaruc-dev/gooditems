<?php

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The sign-in, sign-up, password and profile pages: which page and props each
| state renders, the validation messages the forms show, and the toasts that
| confirm a save. The Breeze tests in tests/Feature/Auth cover the flows themselves.
*/

describe('guest pages', function () {
    it('renders each page for guests', function (string $url, string $component) {
        $this->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component));
    })->with([
        'log in' => ['/login', 'Auth/Login'],
        'create an account' => ['/register', 'Auth/Register'],
        'forgot password' => ['/forgot-password', 'Auth/ForgotPassword'],
    ]);

    it('offers a password reset link on the login page', function () {
        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('canResetPassword', true)
            ->where('status', null));
    });

    it('shows the status after a password reset on the login page', function () {
        $this->withSession(['status' => 'Your password has been reset.'])
            ->get('/login')
            ->assertInertia(fn (Assert $page) => $page
                ->where('status', 'Your password has been reset.'));
    });

    it('fills the reset page from the link', function () {
        $this->get('/reset-password/a-token?email=lia@example.com')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('token', 'a-token')
                ->where('email', 'lia@example.com'));
    });

    it('sends signed-in people home instead', function (string $url) {
        $this->actingAs(User::factory()->create())
            ->get($url)
            ->assertRedirect('/');
    })->with(['/login', '/register', '/forgot-password']);
});

describe('validation', function () {
    it('asks for both login fields', function () {
        $this->from('/login')->post('/login', [])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email', 'password']);
    });

    it('rejects a wrong password on the email field without saying which part was wrong', function () {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'not-it'])
            ->assertSessionHasErrors(['email' => trans('auth.failed')])
            ->assertSessionDoesntHaveErrors('password');
        $this->assertGuest();
    });

    it('asks for every sign-up field', function () {
        $this->from('/register')->post('/register', [])
            ->assertSessionHasErrors(['name', 'email', 'password']);
    });

    it('rejects sign-up passwords that are short or do not match', function (array $password) {
        $this->from('/register')->post('/register', [
            'name' => 'Lia Mendoza',
            'email' => 'lia@example.com',
            ...$password,
        ])->assertSessionHasErrors('password');
        $this->assertGuest();
    })->with([
        'too short' => [['password' => 'short', 'password_confirmation' => 'short']],
        'does not match' => [['password' => 'long-enough-1', 'password_confirmation' => 'long-enough-2']],
    ]);

    it('rejects an email that already has an account', function () {
        $user = User::factory()->create();

        $this->from('/register')->post('/register', [
            'name' => 'Someone Else',
            'email' => $user->email,
            'password' => 'long-enough-1',
            'password_confirmation' => 'long-enough-1',
        ])->assertSessionHasErrors('email');
    });

    it('says when no account uses the email on the forgot password page', function () {
        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHasErrors(['email' => trans(Password::INVALID_USER)]);
    });

    it('confirms when the reset link is sent', function () {
        $user = User::factory()->create();

        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status', trans(Password::RESET_LINK_SENT));
    });

    it('rejects a reset with an invalid token', function () {
        $user = User::factory()->create();

        $this->post('/reset-password', [
            'token' => 'wrong',
            'email' => $user->email,
            'password' => 'long-enough-1',
            'password_confirmation' => 'long-enough-1',
        ])->assertSessionHasErrors(['email' => trans(Password::INVALID_TOKEN)]);
    });

    it('rejects a wrong password on the confirm page', function () {
        $this->actingAs(User::factory()->create())
            ->from('/confirm-password')
            ->post('/confirm-password', ['password' => 'not-it'])
            ->assertSessionHasErrors('password');
    });
});

describe('email verification page', function () {
    it('shows the page to unconfirmed accounts', function () {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/verify-email')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/VerifyEmail')
                ->where('status', null));
    });

    it('confirms a resent link', function () {
        $this->actingAs(User::factory()->unverified()->create())
            ->withSession(['status' => 'verification-link-sent'])
            ->get('/verify-email')
            ->assertInertia(fn (Assert $page) => $page->where('status', 'verification-link-sent'));
    });
});

describe('profile', function () {
    it('sends guests to log in', function () {
        $this->get('/profile')->assertRedirect('/login');
    });

    it('renders for every role', function (string $state) {
        $user = User::factory()->{$state}()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('auth.user.email', $user->email));
    })->with(['user' => 'unverified', 'moderator' => 'moderator', 'admin' => 'admin']);

    it('confirms saved details with a toast', function () {
        $this->actingAs(User::factory()->create())
            ->patch('/profile', ['name' => 'Lia Mendoza', 'email' => 'lia@example.com'])
            ->assertRedirect('/profile')
            ->assertInertiaFlash('toast.type', 'success')
            ->assertInertiaFlash('toast.message', 'Your details are saved.');
    });

    it('validates details', function (array $input, string $field) {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs(User::factory()->create())
            ->from('/profile')
            ->patch('/profile', $input)
            ->assertRedirect('/profile')
            ->assertSessionHasErrors($field);
    })->with([
        'name missing' => [['name' => '', 'email' => 'lia@example.com'], 'name'],
        'email not an email' => [['name' => 'Lia', 'email' => 'lia'], 'email'],
        'email taken' => [['name' => 'Lia', 'email' => 'taken@example.com'], 'email'],
    ]);

    it('confirms a changed password with a toast', function () {
        $this->actingAs(User::factory()->create())
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'long-enough-1',
                'password_confirmation' => 'long-enough-1',
            ])
            ->assertRedirect('/profile')
            ->assertInertiaFlash('toast.message', 'Your password is changed.');
    });

    it('validates a new password', function (array $input, string $field) {
        $this->actingAs(User::factory()->create())
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'long-enough-1',
                'password_confirmation' => 'long-enough-1',
                ...$input,
            ])
            ->assertSessionHasErrors($field);
    })->with([
        'wrong current password' => [['current_password' => 'not-it'], 'current_password'],
        'too short' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
        'does not match' => [['password_confirmation' => 'something-else'], 'password'],
    ]);

    it('confirms a deleted account with a toast on the home page', function () {
        $this->actingAs(User::factory()->create())
            ->delete('/profile', ['password' => 'password'])
            ->assertRedirect('/')
            ->assertInertiaFlash('toast.message', 'Your account is deleted.');

        $this->assertGuest();
    });
});
