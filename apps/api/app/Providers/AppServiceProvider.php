<?php

namespace App\Providers;

use App\Models\Mosque;
use App\Modules\AccessControl\Presentation\Policies\MosquePolicy;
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
        Gate::policy(Mosque::class, MosquePolicy::class);
    }
}
