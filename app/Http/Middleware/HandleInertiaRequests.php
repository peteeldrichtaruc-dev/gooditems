<?php

namespace App\Http\Middleware;

use App\Enums\PayoutStatus;
use App\Enums\ProblemStatus;
use App\Enums\StoreStatus;
use App\Enums\SubOrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payout;
use App\Models\ProblemReport;
use App\Models\Review;
use App\Models\Store;
use App\Models\SubOrder;
use App\Rules\Turnstile;
use App\Support\Basket;
use App\Support\DemoBanner;
use App\Support\Legal;
use App\Support\OnlinePaymentMethods;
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
            // The demo site notice (DEMO_MODE), or null: a strip above every layout.
            'demoBanner' => DemoBanner::text(),
            // The online methods shown to shoppers ("GCash, Maya or card").
            'onlinePayment' => fn () => [
                'labels' => OnlinePaymentMethods::labels(),
                'summary' => OnlinePaymentMethods::summary(),
            ],
            // Who runs the market (config/gooditems.php): footer contact links.
            'contact' => fn () => Legal::contact(),
            // The footer's © year (Manila time, from the server so SSR and the
            // browser agree) and the designer credit.
            'footer' => fn () => self::footer(),
            'auth' => fn () => $this->auth($request),
            // Counts for the dashboard navigation, only inside /admin.
            'adminCounts' => fn () => $request->routeIs('admin.*') && $request->user()?->can('viewAny', Store::class)
                ? [
                    'pendingStores' => Store::query()->where('status', StoreStatus::Pending)->count(),
                    'pendingPayouts' => $request->user()->can('viewAny', Payout::class)
                        ? Payout::query()->where('status', PayoutStatus::Requested)->count() : 0,
                    'escalatedProblems' => ProblemReport::query()->where('status', ProblemStatus::Escalated)->count(),
                ]
                : null,
            // Counts for the seller navigation, only inside /vendor.
            'vendorCounts' => fn () => $request->routeIs('vendor.*') && $request->user()?->can('viewAny', SubOrder::class)
                ? [
                    'newOrders' => $request->user()->store->subOrders()->where('status', SubOrderStatus::Pending)->count(),
                    // Problems waiting on the stall: a reply, or a returned item to deal with.
                    'openProblems' => ProblemReport::query()->whereIn('status', [ProblemStatus::Open, ProblemStatus::AwaitingReturn])
                        ->whereHas('subOrder', fn ($q) => $q->where('store_id', $request->user()->store->id))->count(),
                    'unrepliedReviews' => Review::query()->visible()->whereNull('reply')
                        ->whereHas('product', fn ($q) => $q->where('store_id', $request->user()->store->id))->count(),
                ]
                : null,
            // Public site key for the Turnstile widget; null when the check is off.
            'turnstile' => fn () => [
                'siteKey' => Turnstile::enabled() ? config('services.turnstile.site_key') : null,
            ],
            // Header basket count: total items (2 mugs and a bag are 3).
            'basket' => fn () => ['count' => Basket::for($request)->count()],
            // Top-level categories for the storefront aisle strip, home and footer.
            'navCategories' => fn () => Category::query()->topLevel()->ordered()
                ->get(['slug', 'name', 'blurb', 'icon'])
                ->map(fn (Category $category) => [
                    'slug' => $category->slug,
                    'name' => $category->name,
                    'blurb' => $category->blurb,
                    'icon' => $category->icon?->value,
                ])->all(),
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
        $store = $user?->store;

        return [
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'role_label' => $user->role->label(),
            ] : null,
            // The user's own store, for the account menu ("Your application").
            'store' => $store ? [
                'name' => $store->name,
                'status' => $store->status->value,
            ] : null,
            'can' => [
                'accessAdmin' => $user?->can('access-admin') ?? false,
                'managePlatform' => $user?->can('manage-platform') ?? false,
                'reviewStores' => $user?->can('viewAny', Store::class) ?? false,
                'viewOrders' => $user?->can('viewAny', Order::class) ?? false,
                'accessVendor' => $user?->can('access-vendor') ?? false,
                'fulfilOrders' => $user?->can('fulfil-orders') ?? false,
            ],
        ];
    }

    /** @return array{year: int, credit: array{name: string, url: ?string}|null} */
    public static function footer(): array
    {
        $name = trim((string) config('gooditems.credit.name'));
        $url = trim((string) config('gooditems.credit.url'));

        return [
            'year' => now('Asia/Manila')->year,
            'credit' => $name === '' ? null : [
                'name' => $name,
                // Only web addresses become links.
                'url' => preg_match('#^https?://#i', $url) ? $url : null,
            ],
        ];
    }
}
