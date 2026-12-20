<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** For someone who has lost their authenticator and recovery codes. Run on the server, never from the web. */
class ResetTwoFactor extends Command
{
    protected $signature = 'users:reset-two-factor {email : The account email}';

    protected $description = 'Turn off two-factor sign-in for an account that has lost its second factor';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No account has that email.');

            return self::FAILURE;
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        $this->info("Two-factor sign-in is off for {$user->email}. They can turn it on again from their account.");

        return self::SUCCESS;
    }
}
