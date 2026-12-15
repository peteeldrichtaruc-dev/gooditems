<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A suspended account is signed out on its next request, even one already in
 * flight when it was suspended (its sessions are deleted at the same time).
 */
class SignOutSuspendedUsers
{
    public const MESSAGE = 'This account is suspended. We emailed you the reason; reply to that email if you think it’s a mistake.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSuspended()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => self::MESSAGE]);
        }

        return $next($request);
    }
}
