<?php

namespace App\Http\Middleware;

use App\Rules\Turnstile;
use App\Support\StorefrontDemoData;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // The one source for the product name in UI text and titles (APP_NAME).
            'appName' => config('app.name'),
            'auth' => fn () => $this->auth($request),
            // Public site key for the Turnstile widget; null when the check is off.
            'turnstile' => fn () => [
                'siteKey' => Turnstile::enabled() ? config('services.turnstile.site_key') : null,
            ],
            // Categories for the storefront aisle strip and footer. Demo data in local
            // only until chunk 2/3 brings real categories; empty everywhere else.
            'navCategories' => fn () => StorefrontDemoData::enabled()
                ? StorefrontDemoData::categories()
                : [],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }

    /**
     * The signed-in user as an explicit array (never the raw model) plus the
     * abilities pages may use. Abilities come from Gates only.
     *
     * @return array{user: array<string, mixed>|null, can: array<string, bool>}
     */
    private function auth(Request $request): array
    {
        $user = $request->user();

        return [
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'role_label' => $user->role->label(),
            ] : null,
            'can' => [
                'accessAdmin' => $user?->can('access-admin') ?? false,
                'managePlatform' => $user?->can('manage-platform') ?? false,
            ],
        ];
    }
}
