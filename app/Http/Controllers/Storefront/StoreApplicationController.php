<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreApplicationRequest;
use App\Models\Store;
use App\Support\Commission;
use App\Support\Legal;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A signed-in, confirmed user applies to open a store, follows the review and
 * edits or resends the application. Approving and rejecting is staff work
 * (admin area, step 2).
 */
class StoreApplicationController extends Controller
{
    public function create(): Response
    {
        Gate::authorize('create', Store::class);

        return Inertia::render('Storefront/StoreApplication/Form', [
            'application' => null,
            'commission' => Commission::percent(Commission::platformBps()),
        ]);
    }

    public function store(StoreApplicationRequest $request): RedirectResponse
    {
        $store = new Store($this->details($request));
        $store->user()->associate($request->user());
        $store->logo_path = $this->storeImage($request->file('logo'));
        $store->banner_path = $this->storeImage($request->file('banner'));
        $store->submitted_at = now();
        $store->seller_terms_version = Legal::version('seller-terms');
        $store->seller_terms_accepted_at = now();
        $store->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Application sent. We’ll email you when it’s reviewed.']);

        return to_route('sell.application');
    }

    public function show(Request $request): Response|RedirectResponse
    {
        $store = $request->user()->store;

        if (! $store) {
            return to_route('sell');
        }

        return Inertia::render('Storefront/StoreApplication/Show', [
            'application' => $this->application($store),
            'can' => [
                'edit' => $request->user()->can('updateApplication', $store),
            ],
        ]);
    }

    public function edit(Request $request): Response|RedirectResponse
    {
        $store = $request->user()->store;

        if (! $store) {
            return to_route('sell');
        }

        Gate::authorize('updateApplication', $store);

        return Inertia::render('Storefront/StoreApplication/Form', [
            'application' => $this->application($store),
        ]);
    }

    public function update(StoreApplicationRequest $request): RedirectResponse
    {
        // StoreApplicationRequest has authorized this (an editable application exists).
        $store = $request->user()->store;

        $resent = $store->status === StoreStatus::Rejected;

        $store->fill($this->details($request));

        foreach (['logo', 'banner'] as $image) {
            if ($request->hasFile($image)) {
                $old = $store->{$image.'_path'};
                $store->{$image.'_path'} = $this->storeImage($request->file($image));
                if ($old) {
                    Media::delete($old);
                }
            }
        }

        if ($resent) {
            $store->status = StoreStatus::Pending;
            $store->rejection_reason = null;
            $store->submitted_at = now();
        }

        $store->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $resent
            ? 'Application sent again. We’ll email you when it’s reviewed.'
            : 'Application updated.']);

        return to_route('sell.application');
    }

    /** @return array<string, mixed> */
    private function details(StoreApplicationRequest $request): array
    {
        return $request->safe()->except(['logo', 'banner', 'turnstile_token']);
    }

    private function storeImage(?UploadedFile $file): ?string
    {
        return $file?->store('stores', Media::diskName()) ?: null;
    }

    /** @return array<string, mixed> */
    private function application(Store $store): array
    {
        return [
            'name' => $store->name,
            'slug' => $store->slug,
            'tagline' => $store->tagline,
            'description' => $store->description,
            'logo_url' => $store->logoUrl(400),
            'banner_url' => $store->bannerUrl(1600),
            'contact_email' => $store->contact_email,
            'contact_phone' => $store->contact_phone,
            'address_street' => $store->address_street,
            'address_barangay' => $store->address_barangay,
            'address_city' => $store->address_city,
            'address_province' => $store->address_province,
            'address_region' => $store->address_region,
            'address_postal_code' => $store->address_postal_code,
            'status' => $store->status->value,
            'status_label' => $store->status->label(),
            'rejection_reason' => $store->rejection_reason,
            'suspension_reason' => $store->suspension_reason,
            'submitted_at' => $store->submitted_at?->toIso8601String(),
            'reviewed_at' => $store->reviewed_at?->toIso8601String(),
        ];
    }
}
