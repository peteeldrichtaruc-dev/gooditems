<?php

namespace App\Http\Controllers\Account;

use App\Enums\PhRegion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\AddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** The shopper's saved delivery addresses: list, add, edit, delete, choose a default. */
class AddressController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Account/Addresses/Index', [
            'addresses' => $request->user()->addresses()->get()->map->toCard()->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        // From checkout: come back there once the address is saved.
        $fromCheckout = $request->query('return') === 'checkout';
        if ($fromCheckout) {
            redirect()->setIntendedUrl(route('checkout.show'));
        }

        return Inertia::render('Account/Addresses/Form', [
            'address' => null,
            'fromCheckout' => $fromCheckout,
            'regions' => PhRegion::options(),
            // The first address is the default; the name is a fair guess for the recipient.
            'defaults' => [
                'recipient_name' => $request->user()->name,
                'is_default' => ! $request->user()->addresses()->exists(),
            ],
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            $address = $user->addresses()->create($request->fields());
            if ($request->boolean('is_default') || $user->addresses()->count() === 1) {
                $address->makeDefault();
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Address saved.']);

        return redirect()->intended(route('account.addresses.index'));
    }

    public function edit(Address $address): Response
    {
        Gate::authorize('update', $address);

        return Inertia::render('Account/Addresses/Form', [
            'address' => $address->toForm(),
            'regions' => PhRegion::options(),
            'defaults' => null,
        ]);
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);

        DB::transaction(function () use ($request, $address) {
            $address->update($request->fields());
            if ($request->boolean('is_default')) {
                $address->makeDefault();
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Address saved.']);

        return redirect()->route('account.addresses.index');
    }

    public function makeDefault(Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);

        DB::transaction(fn () => $address->makeDefault());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Default address changed.']);

        return back();
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        Gate::authorize('delete', $address);

        DB::transaction(function () use ($request, $address) {
            $wasDefault = $address->is_default;
            $address->delete();
            // Keep one default while any address is left.
            if ($wasDefault) {
                $request->user()->addresses()->first()?->makeDefault();
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Address deleted.']);

        return redirect()->route('account.addresses.index');
    }
}
