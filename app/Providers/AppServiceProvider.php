<?php

namespace App\Providers;

use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Model::preventLazyLoading(! $this->app->isProduction());

        // Sellers keep their account while their store has orders (the orders need it).
        Gate::define('delete-account', fn (User $user): bool => ! $user->store()->whereHas('subOrders')->exists());

        // Staff abilities. Role checks live here and nowhere else; pages get them as `can` booleans.
        Gate::define('access-admin', fn (User $user): bool => $user->role->isStaff());
        Gate::define('manage-platform', fn (User $user): bool => $user->role === UserRole::Admin);
        // Vendor is store ownership, not a role: the user's store must be approved.
        Gate::define('access-vendor', fn (User $user): bool => $user->store?->status === StoreStatus::Approved);
        // Orders already placed stay workable while a store is suspended (pack, ship, cancel).
        Gate::define('fulfil-orders', fn (User $user): bool => in_array($user->store?->status, [StoreStatus::Approved, StoreStatus::Suspended], true));

        $this->rateLimits();

        // /up (the health check) also needs the database; a failure here makes it a 500.
        Event::listen(DiagnosingHealth::class, fn () => DB::select('select 1'));
    }

    /**
     * Named limits for forms people (or bots) could hammer. Login has its own,
     * per email and address (LoginRequest). Over a limit, the person gets a
     * toast with the wait (bootstrap/app.php), not an error page.
     */
    private function rateLimits(): void
    {
        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(20)->by($request->ip()),
        ]);

        // Each reset email goes to a real inbox: few per address, more per network.
        RateLimiter::for('password-email', fn (Request $request) => [
            Limit::perMinute(3)->by('email:'.mb_strtolower((string) $request->input('email'))),
            Limit::perHour(20)->by($request->ip()),
        ]);

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));

        // Plain database search: generous for people, a ceiling for scrapers.
        // Browsing without a search term isn't limited.
        RateLimiter::for('search', fn (Request $request) => trim((string) $request->query('q')) === ''
            ? Limit::none()
            : Limit::perMinute(60)->by($request->ip()));

        RateLimiter::for('store-application', fn (Request $request) => Limit::perHour(10)->by((string) $request->user()?->id ?: $request->ip()));
    }
}
