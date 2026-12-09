<?php

namespace App\Providers;

use App\Models\Mosque;
use App\Modules\AccessControl\Presentation\Policies\MosquePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        Gate::policy(Mosque::class, MosquePolicy::class);

        // Applied before authentication, so the limit is per client IP.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(
            (int) config('app.api_rate_limit_per_minute', 120),
        )->by($request->ip()));
    }
}
