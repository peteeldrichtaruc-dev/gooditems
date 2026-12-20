<?php

namespace App\Http\Controllers\Account;

use App\Actions\Users\AcceptTwoFactorCode;
use App\Enums\ModerationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ConfirmTwoFactorRequest;
use App\Http\Requests\Account\DisableTwoFactorRequest;
use App\Models\ModerationLog;
use App\Support\RecoveryCodes;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Two-factor sign-in on the account: set it up with an authenticator app, see
 * the recovery codes once, and turn it off. Required for admins and moderators
 * (EnsureStaffHasTwoFactor); optional for everyone else.
 */
class TwoFactorController extends Controller
{
    /** The secret for a set-up in progress. It is saved only once a code is confirmed. */
    private const SETUP = 'two_factor.setup';

    public function show(Request $request): Response
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return Inertia::render('Account/Security/Index', [
                'enabled' => true,
                'required' => $user->mustUseTwoFactor(),
                'enabledSince' => $user->two_factor_confirmed_at->toFormattedDateString(),
                'setup' => null,
                'recoveryCodes' => $request->session()->get('recovery_codes'),
                'status' => session('status'),
            ]);
        }

        $secret = $request->session()->get(self::SETUP);
        if (! is_string($secret)) {
            $secret = Totp::generateSecret();
            $request->session()->put(self::SETUP, $secret);
        }

        return Inertia::render('Account/Security/Index', [
            'enabled' => false,
            'required' => $user->mustUseTwoFactor(),
            'enabledSince' => null,
            'setup' => [
                'secret' => $secret,
                'uri' => Totp::otpauthUri($secret, $user->email, config('app.name')),
            ],
            'recoveryCodes' => null,
            'status' => session('status'),
        ]);
    }

    public function confirm(ConfirmTwoFactorRequest $request): RedirectResponse
    {
        $user = $request->user();
        $secret = $request->session()->get(self::SETUP);

        if (! is_string($secret) || $user->hasTwoFactorEnabled()) {
            return to_route('account.security.show')->with('status', 'Your set-up has expired. Start again.');
        }

        $step = Totp::matchStep($secret, $request->string('code')->toString());

        if ($step === null) {
            throw ValidationException::withMessages([
                'code' => 'That code didn’t match. Check the code in your app and try again.',
            ]);
        }

        $codes = RecoveryCodes::generate();

        DB::transaction(function () use ($user, $secret, $step, $codes): void {
            $user->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_recovery_codes' => array_map(RecoveryCodes::hash(...), $codes),
                'two_factor_confirmed_at' => now(),
                'two_factor_last_step' => $step,
            ])->save();

            ModerationLog::record($user, ModerationAction::TwoFactorEnabled, $user);
        });

        $request->session()->forget(self::SETUP);

        return to_route('account.security.show')
            ->with('recovery_codes', $codes)
            ->with('status', 'Two-factor sign-in is on.');
    }

    public function disable(DisableTwoFactorRequest $request, AcceptTwoFactorCode $accept): RedirectResponse
    {
        $user = $request->user();

        if ($user->mustUseTwoFactor()) {
            return to_route('account.security.show')
                ->with('status', 'Two-factor sign-in is required for your role, so it can’t be turned off.');
        }

        if (! $user->hasTwoFactorEnabled()) {
            return to_route('account.security.show');
        }

        if (! $accept($user, $request->string('code')->toString())) {
            throw ValidationException::withMessages([
                'code' => 'That code didn’t work. Check it and try again, or use a recovery code.',
            ]);
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'two_factor_last_step' => null,
            ])->save();

            ModerationLog::record($user, ModerationAction::TwoFactorDisabled, $user);
        });

        return to_route('account.security.show')->with('status', 'Two-factor sign-in is off.');
    }
}
