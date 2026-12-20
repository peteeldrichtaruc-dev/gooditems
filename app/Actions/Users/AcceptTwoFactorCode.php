<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Support\RecoveryCodes;
use App\Support\Totp;
use Illuminate\Support\Facades\DB;

/**
 * Checks a second-factor entry: a 6-digit authenticator code, or an unused
 * recovery code. Both are single-use. Used by sign-in, turning two-factor off,
 * and the account security page.
 */
final class AcceptTwoFactorCode
{
    public function __invoke(User $user, string $input): bool
    {
        $input = trim($input);

        if (preg_match('/^\d{6}$/', $input) === 1) {
            return $this->authenticatorCode($user, $input);
        }

        return $this->recoveryCode($user, $input);
    }

    private function authenticatorCode(User $user, string $code): bool
    {
        $step = Totp::matchStep($user->two_factor_secret, $code, $user->two_factor_last_step);

        if ($step === null) {
            return false;
        }

        // Claimed in one conditional update, so two requests can't both use the same step.
        return User::query()
            ->whereKey($user->id)
            ->where(fn ($query) => $query->whereNull('two_factor_last_step')
                ->orWhere('two_factor_last_step', '<', $step))
            ->update(['two_factor_last_step' => $step]) === 1;
    }

    private function recoveryCode(User $user, string $code): bool
    {
        if ($code === '') {
            return false;
        }

        return DB::transaction(function () use ($user, $code): bool {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $hash = RecoveryCodes::hash($code);
            $codes = $locked->two_factor_recovery_codes ?? [];

            foreach ($codes as $index => $stored) {
                if (hash_equals($stored, $hash)) {
                    unset($codes[$index]);
                    $locked->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                    return true;
                }
            }

            return false;
        });
    }
}
