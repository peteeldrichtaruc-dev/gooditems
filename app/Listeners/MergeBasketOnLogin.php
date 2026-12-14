<?php

namespace App\Listeners;

use App\Actions\Basket\MergeGuestBasket;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Sign-in and sign-up both fire Login: bring the guest basket along. */
class MergeBasketOnLogin
{
    public function __construct(
        private readonly Request $request,
        private readonly MergeGuestBasket $merge,
    ) {}

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User || ! $this->request->hasSession()) {
            return;
        }

        $ownItems = ($this->merge)($event->user, $this->request->session());

        if ($ownItems > 0) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => $ownItems === 1
                    ? 'We took 1 item out of your basket: it’s from your own stall.'
                    : "We took {$ownItems} items out of your basket: they’re from your own stall.",
            ]);
        }
    }
}
