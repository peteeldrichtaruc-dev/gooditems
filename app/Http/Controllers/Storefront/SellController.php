<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Sell on Gooditems": what selling here involves, and the one next step for
 * whoever is looking (sign up, confirm email, apply, or follow the application).
 */
class SellController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $store = $user?->store;

        return Inertia::render('Storefront/Sell', [
            'next' => match (true) {
                $user === null => 'sign-up',
                $store !== null => 'application',
                ! $user->hasVerifiedEmail() => 'confirm-email',
                default => 'apply',
            },
            'application' => $store ? [
                'name' => $store->name,
                'status' => $store->status->value,
                'status_label' => $store->status->label(),
            ] : null,
        ]);
    }
}
