<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Users\AcceptTwoFactorCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorChallengeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The second step of sign-in. The password was right, but the account isn't
 * signed in until a code is accepted. AuthenticatedSessionController leaves the
 * account id and "remember me" choice in the session under PENDING.
 */
class TwoFactorChallengeController extends Controller
{
    public const PENDING = 'two_factor.pending';

    public function show(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has(self::PENDING)) {
            return to_route('login');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function store(TwoFactorChallengeRequest $request, AcceptTwoFactorCode $accept): RedirectResponse
    {
        $pending = $request->session()->get(self::PENDING);
        $user = is_array($pending) ? User::query()->find($pending['id']) : null;

        if ($user === null || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(self::PENDING);

            return to_route('login')->withErrors(['email' => 'Please log in again.']);
        }

        if (! $accept($user, $request->string('code')->toString())) {
            throw ValidationException::withMessages([
                'code' => 'That code didn’t work. Check it and try again, or use a recovery code.',
            ]);
        }

        $request->session()->forget(self::PENDING);
        Auth::login($user, (bool) $pending['remember']);
        $request->session()->regenerate();

        return redirect()->intended(route('home', absolute: false));
    }
}
