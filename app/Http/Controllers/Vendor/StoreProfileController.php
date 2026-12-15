<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\UpdateStoreProfileRequest;
use App\Support\Money;
use App\Support\ShippingDefaults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** The seller edits their approved store: details, images, contact, pickup and shipping fee. */
class StoreProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $store = $request->user()->store;

        return Inertia::render('Vendor/StoreProfile', [
            'store' => [
                'name' => $store->name,
                'slug' => $store->slug,
                'tagline' => $store->tagline,
                'description' => $store->description,
                'logo_url' => $store->logoUrl(),
                'banner_url' => $store->bannerUrl(),
                'contact_email' => $store->contact_email,
                'contact_phone' => $store->contact_phone,
                'address_street' => $store->address_street,
                'address_barangay' => $store->address_barangay,
                'address_city' => $store->address_city,
                'address_province' => $store->address_province,
                'address_region' => $store->address_region,
                'address_postal_code' => $store->address_postal_code,
                // An unset fee starts from the platform's suggestion (the seller still saves it).
                'shipping_fee' => match (true) {
                    $store->shipping_fee_cents !== null => Money::centavosToPesos($store->shipping_fee_cents),
                    ($suggested = ShippingDefaults::suggestedCents()) !== null => Money::centavosToPesos($suggested),
                    default => null,
                },
            ],
            'shipping' => [
                'suggested' => $store->shipping_fee_cents === null && ShippingDefaults::suggestedCents() !== null,
                'max_label' => Money::format(ShippingDefaults::maxCents()),
            ],
        ]);
    }

    public function update(UpdateStoreProfileRequest $request): RedirectResponse
    {
        $store = $request->user()->store;

        $store->fill($request->safe()->except(['logo', 'banner', 'shipping_fee']));
        $store->shipping_fee_cents = $request->shippingFeeCentavos();

        foreach (['logo', 'banner'] as $image) {
            if ($request->hasFile($image)) {
                $old = $store->{$image.'_path'};
                $store->{$image.'_path'} = $request->file($image)->store('stores', 'public');
                if ($old) {
                    Storage::disk('public')->delete($old);
                }
            }
        }

        $store->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Store profile saved.']);

        return to_route('vendor.store.edit');
    }
}
