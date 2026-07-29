<?php

namespace App\Providers;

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

        // Super Admin & primary admin email bypass all permissions
        Gate::before(function ($user, $ability) {
            return ($user->email === 'admin@simklinik.com' || $user->hasRole('super_admin')) ? true : null;
        });
    }
}

