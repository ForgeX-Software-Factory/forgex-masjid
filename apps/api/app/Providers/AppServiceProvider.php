<?php

namespace App\Providers;

use App\Models\Mosque;
use App\Modules\AccessControl\Presentation\Policies\MosquePolicy;
use App\Modules\Notifications\Application\PushGateway;
use App\Modules\Notifications\Infrastructure\DisabledPushGateway;
use App\Modules\Notifications\Infrastructure\FcmPushGateway;
use App\Modules\Quran\Domain\QuranStructure;
use App\Modules\Quran\Domain\QuranText;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
        // FCM when credentials are configured; otherwise campaigns are skipped.
        $this->app->singleton(PushGateway::class, function (): PushGateway {
            $gateway = new FcmPushGateway(
                (string) config('services.fcm.project_id', ''),
                (string) config('services.fcm.credentials_path', ''),
                (int) config('services.fcm.timeout_seconds', 10),
            );

            return $gateway->isConfigured() ? $gateway : new DisabledPushGateway;
        });

        // Vendored, read-only Qur'an structure (docs/QURAN-METADATA-MANIFEST.md).
        $this->app->singleton(QuranStructure::class, fn (): QuranStructure => QuranStructure::fromFile(resource_path('quran/structure.json')));
        $this->app->singleton(QuranText::class, fn ($app): QuranText => new QuranText(
            (string) config('quran.text.path'),
            (string) config('quran.text.sha256'),
            $app->make(QuranStructure::class),
            static fn (string $key, \Closure $loader): array => Cache::rememberForever($key, $loader),
        ));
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
