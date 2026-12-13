<?php

namespace App\Providers;

use App\Models\Submission;
use App\Policies\SubmissionPolicy;
use App\Support\DatabaseProfile;
use App\View\Composers\TopbarNotificationComposer;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
            $aktif = DatabaseProfile::connection();

            config([
                'database.default' => $aktif,
                'queue.failed.database' => $aktif,
                'queue.batching.database' => $aktif,
            ]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Submission::class, SubmissionPolicy::class);
        View::composer('layouts.topbar', TopbarNotificationComposer::class);

        $trustedProxies = config('app.trusted_proxies');
        if (filled($trustedProxies)) {
            TrustProxies::at(
                $trustedProxies === '*'
                    ? '*'
                    : array_values(array_filter(array_map('trim', explode(',', (string) $trustedProxies))))
            );
        }
    }
}
