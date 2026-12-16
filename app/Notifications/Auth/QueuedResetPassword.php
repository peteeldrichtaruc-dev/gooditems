<?php

namespace App\Notifications\Auth;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Laravel's password reset email, sent by the queue worker. */
class QueuedResetPassword extends ResetPassword implements ShouldQueue
{
    use Queueable;
}
