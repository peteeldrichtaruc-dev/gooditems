<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\Turnstile;
use App\Support\Legal;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'turnstile_token' => [new Turnstile($request->ip())],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Signing up means agreeing to the Terms and Privacy Policy (the line under the button).
        // Demo sites (AUTO_VERIFY_EMAIL) mark the address verified up front. The
        // Registered event then sends no verification mail, because the listener
        // skips users who are already verified.
        $user->forceFill([
            'terms_version' => Legal::version('terms'),
            'terms_accepted_at' => now(),
            'email_verified_at' => config('gooditems.demo.auto_verify_email') ? now() : null,
        ])->save();

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('home', absolute: false));
    }
}
