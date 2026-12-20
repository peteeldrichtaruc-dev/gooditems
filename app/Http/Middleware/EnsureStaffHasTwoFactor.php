<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admins and moderators can't open the staff areas until two-factor sign-in is on. */
class EnsureStaffHasTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->mustUseTwoFactor() && ! $user->hasTwoFactorEnabled()) {
            return to_route('account.security.show')
                ->with('status', 'Turn on two-factor sign-in to use the staff area.');
        }

        return $next($request);
    }
}
