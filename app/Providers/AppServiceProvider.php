<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Proforma;
use App\Observers\ProformaObserver;
use App\Services\PermissionRegistry;
use Illuminate\Support\Facades\Gate;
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
        Proforma::observe(ProformaObserver::class);

        Gate::before(function (User $user, string $ability): ?bool {
            return array_key_exists($ability, PermissionRegistry::all())
                ? $user->hasPermission($ability)
                : null;
        });
    }
}
