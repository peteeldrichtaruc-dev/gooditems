<?php

namespace App\Providers;

use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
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
    }
}
