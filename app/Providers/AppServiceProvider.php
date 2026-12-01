<?php

namespace App\Providers;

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
     *
     * Note: the /sanctum/csrf-cookie route is registered automatically by
     * Sanctum's service provider (v4+); no explicit Sanctum::routes() needed.
     */
    public function boot(): void
    {
        //
    }
}
