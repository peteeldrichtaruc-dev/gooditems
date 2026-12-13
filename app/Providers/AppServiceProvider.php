<?php

namespace App\Providers;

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

        // Staff abilities. Role checks live here and nowhere else; pages get them as `can` booleans.
        Gate::define('access-admin', fn (User $user): bool => $user->role->isStaff());
        Gate::define('manage-platform', fn (User $user): bool => $user->role === UserRole::Admin);
    }
}
