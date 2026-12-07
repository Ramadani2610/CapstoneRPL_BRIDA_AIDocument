<?php

namespace App\Providers;

use App\Support\DatabaseProfile;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Pick local or cloud before anything resolves a connection.
        // DatabaseProfile caches the probe, so this costs ~0.1 ms per request.
        if (config('database.default') === 'pgsql') {
            config(['database.default' => DatabaseProfile::connection()]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
