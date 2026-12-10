<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Modules\Privacy\Application\ApplyRetention;
use App\Support\ProductionReadiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Concerns\InteractsWithAnnouncements;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use InteractsWithAnnouncements;
    use InteractsWithMosques;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
    }

    public function test_api_responses_carry_security_headers(): void
    {
        $response = $this->getJson('/api/v1/mosques')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'")
            ->assertHeaderMissing('X-Powered-By')
            ->assertHeaderMissing('Strict-Transport-Security');

        // Errors carry them too.
        $this->getJson('/api/v1/mosques/missing-mosque')->assertNotFound()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_authenticated_responses_are_not_cacheable_and_https_gets_hsts(): void
    {
        $user = $this->profile();

        $this->actingAsProfile($user)->getJson('/api/v1/me')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->flushHeaders()->getJson('https://localhost/api/v1/mosques')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_unexpected_errors_do_not_expose_internals(): void
    {
        config(['app.debug' => false]);
        Route::middleware('api')->prefix('api/v1')->get('/__boom', fn () => throw new RuntimeException('secret detail in /var/www'));

        $response = $this->getJson('/api/v1/__boom')->assertStatus(500)
            ->assertExactJson(['error' => ['code' => 'SERVER_ERROR', 'message' => 'The request could not be completed.', 'details' => []]]);

        $this->assertStringNotContainsString('secret detail', $response->getContent());
        $this->assertStringNotContainsString('/var/www', $response->getContent());
    }

    public function test_retention_removes_expired_personal_data_only(): void
    {
        $user = $this->profile();
        $mosque = $this->mosque('Mosque');
        $announcement = $this->announcement($mosque);
        $fresh = $this->deviceToken($user);
        $inactive = $this->deviceToken($user);
        $inactive->last_seen_at = now()->subDays(181);
        $inactive->save();
        $longRevoked = $this->deviceToken($user, revoked: true);
        $longRevoked->revoked_at = now()->subDays(31);
        $longRevoked->save();
        $recentlyRevoked = $this->deviceToken($user, revoked: true);

        foreach ([91, 10] as $age) {
            $delivery = new NotificationDelivery;
            $delivery->user_profile_id = $user->id;
            $delivery->announcement_id = $announcement->id;
            $delivery->campaign_key = "test:{$age}";
            $delivery->status = 'sent';
            $delivery->created_at = now()->subDays($age);
            $delivery->save();
        }
        AuditLog::query()->create(['action' => 'old', 'subject_type' => 'x', 'metadata' => [], 'created_at' => now()->subDays(731)]);
        AuditLog::query()->create(['action' => 'recent', 'subject_type' => 'x', 'metadata' => [], 'created_at' => now()->subDay()]);

        $result = app(ApplyRetention::class)->handle();

        $this->assertSame([
            'notification_deliveries_deleted' => 1,
            'device_tokens_revoked' => 1,
            'device_tokens_deleted' => 1,
            'audit_logs_deleted' => 1,
        ], $result);
        $this->assertNull($fresh->fresh()->revoked_at);
        $this->assertNotNull($inactive->fresh()->revoked_at);
        $this->assertNull($longRevoked->fresh());
        $this->assertNotNull($recentlyRevoked->fresh());
        $this->assertSame(['recent'], AuditLog::query()->pluck('action')->all());
        $this->assertSame(['test:10'], NotificationDelivery::query()->pluck('campaign_key')->all());

        $this->artisan('forgex:apply-retention')->assertSuccessful();
    }

    public function test_production_readiness_check(): void
    {
        // The test environment is deliberately not production-ready.
        $this->assertContains('APP_ENV must be staging or production.', app(ProductionReadiness::class)->problems());
        $this->artisan('forgex:check-production')->assertFailed();

        $testConnection = config('database.default');
        try {
            $this->assertProductionConfigurationIsAccepted();
        } finally {
            // Restore the test database connection for teardown, even on failure.
            config(['database.default' => $testConnection]);
        }
    }

    private function assertProductionConfigurationIsAccepted(): void
    {
        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'app.debug' => false,
            'app.env' => 'production',
            'app.url' => 'https://api.masjid.example',
            'database.default' => 'pgsql',
            'database.connections.pgsql.sslmode' => 'require',
            'database.connections.pgsql.username' => 'forgex_app',
            'services.supabase.url' => 'https://project.supabase.co',
            'services.supabase.jwks_url' => null,
            'services.supabase.allowed_algorithms' => ['ES256'],
            'cors.allowed_origins' => ['https://admin.masjid.example'],
            'queue.default' => 'database',
            'services.fcm.credentials_path' => '',
        ]);
        $this->assertSame([], app(ProductionReadiness::class)->problems());

        config(['cors.allowed_origins' => ['*'], 'app.debug' => true]);
        $this->assertContains('APP_DEBUG must be false.', app(ProductionReadiness::class)->problems());
        $this->assertContains('CORS_ALLOWED_ORIGINS must contain explicit HTTPS origins only.', app(ProductionReadiness::class)->problems());
    }
}
