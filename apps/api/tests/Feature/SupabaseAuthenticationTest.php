<?php

namespace Tests\Feature;

use App\Models\UserProfile;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupabaseAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private string $privateKey;

    private array $jwks;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supabase.url' => 'https://project.test',
            'services.supabase.issuer' => 'https://project.test/auth/v1',
            'services.supabase.jwks_url' => 'https://project.test/auth/v1/.well-known/jwks.json',
            'services.supabase.audience' => 'authenticated',
            'services.supabase.allowed_algorithms' => ['RS256'],
            'services.supabase.jwks_cache_seconds' => 300,
        ]);

        [$this->privateKey, $this->jwks] = $this->newSigningKey('key-1');
        Cache::flush();
    }

    public function test_missing_bearer_token_is_rejected(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $this->fakeJwks($this->jwks);
        [$wrongPrivateKey] = $this->newSigningKey('wrong-key');

        $this->withToken($this->token($wrongPrivateKey, ['kid' => 'key-1']))
            ->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_invalid_issuer_audience_and_role_are_rejected(): void
    {
        $this->fakeJwks($this->jwks);

        foreach ([
            ['iss' => 'https://attacker.test/auth/v1'],
            ['aud' => 'service_role'],
            ['role' => 'service_role'],
        ] as $invalidClaims) {
            $this->withToken($this->token($this->privateKey, $invalidClaims))
                ->getJson('/api/v1/me')
                ->assertUnauthorized()
                ->assertJsonPath('error.code', 'UNAUTHENTICATED');
        }
    }

    public function test_expired_tokens_are_rejected(): void
    {
        $this->fakeJwks($this->jwks);

        $this->withToken($this->token($this->privateKey, ['exp' => time() - 10]))
            ->getJson('/api/v1/me')
            ->assertUnauthorized();
    }

    public function test_valid_user_token_provisions_profile_without_trusting_role_metadata(): void
    {
        $this->fakeJwks($this->jwks);
        $authUserId = (string) Str::uuid();

        $response = $this->withToken($this->token($this->privateKey, [
            'sub' => $authUserId,
            'user_metadata' => [
                'full_name' => 'Aisha Example',
                'role' => 'platform_admin',
            ],
        ]))->getJson('/api/v1/me');

        $response->assertOk()
            ->assertJsonPath('data.display_name', 'Aisha Example')
            ->assertJsonPath('data.preferred_locale', 'ar');

        $profile = UserProfile::query()->where('auth_user_id', $authUserId)->firstOrFail();
        $this->assertFalse($profile->hasPlatformRole('platform_admin'));
        $this->assertSame(1, UserProfile::query()->where('auth_user_id', $authUserId)->count());
    }

    public function test_existing_profile_is_not_overwritten_from_later_token_metadata(): void
    {
        $this->fakeJwks($this->jwks);
        $authUserId = (string) Str::uuid();
        $profile = UserProfile::query()->create([
            'auth_user_id' => $authUserId,
            'display_name' => 'User-selected name',
            'preferred_locale' => 'en',
        ]);

        $this->withToken($this->token($this->privateKey, [
            'sub' => $authUserId,
            'user_metadata' => ['full_name' => 'Stale provider name'],
        ]))->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $profile->id)
            ->assertJsonPath('data.display_name', 'User-selected name')
            ->assertJsonPath('data.preferred_locale', 'en');
    }

    public function test_unknown_key_refreshes_jwks_once_for_key_rotation(): void
    {
        [$rotatedPrivateKey, $rotatedJwks] = $this->newSigningKey('key-2');
        Http::fake([
            'https://project.test/auth/v1/.well-known/jwks.json' => Http::sequence()
                ->push($this->jwks)
                ->push($rotatedJwks),
        ]);

        $this->withToken($this->token($rotatedPrivateKey, ['kid' => 'key-2']))
            ->getJson('/api/v1/me')
            ->assertOk();

        Http::assertSentCount(2);
    }

    public function test_unrecognized_key_ids_cannot_force_repeated_jwks_requests(): void
    {
        $this->fakeJwks($this->jwks);
        $token = $this->token($this->privateKey, ['kid' => 'unknown-key']);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();

        Http::assertSentCount(2);
    }

    public function test_signing_key_service_failure_returns_503(): void
    {
        Http::fake([
            'https://project.test/auth/v1/.well-known/jwks.json' => Http::response([], 503),
        ]);

        $this->withToken($this->token($this->privateKey))
            ->getJson('/api/v1/me')
            ->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'AUTH_PROVIDER_UNAVAILABLE');
    }

    public function test_missing_signing_configuration_fails_closed(): void
    {
        config(['services.supabase.allowed_algorithms' => []]);
        $this->fakeJwks($this->jwks);

        $this->withToken($this->token($this->privateKey))
            ->getJson('/api/v1/me')
            ->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'AUTH_PROVIDER_UNAVAILABLE');
    }

    private function fakeJwks(array $jwks): void
    {
        Http::fake([
            'https://project.test/auth/v1/.well-known/jwks.json' => Http::response($jwks),
        ]);
    }

    private function token(string $privateKey, array $overrides = []): string
    {
        $claims = array_replace([
            'iss' => 'https://project.test/auth/v1',
            'aud' => 'authenticated',
            'sub' => (string) Str::uuid(),
            'role' => 'authenticated',
            'iat' => time(),
            'exp' => time() + 300,
            'user_metadata' => [],
        ], $overrides);
        $keyId = $overrides['kid'] ?? 'key-1';

        return JWT::encode($claims, $privateKey, 'RS256', $keyId);
    }

    private function newSigningKey(string $keyId): array
    {
        $key = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 2048,
        ]);
        $this->assertNotFalse($key);

        $privateKey = '';
        $this->assertTrue(openssl_pkey_export($key, $privateKey));
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);

        return [
            $privateKey,
            [
                'keys' => [[
                    'kty' => 'RSA',
                    'kid' => $keyId,
                    'use' => 'sig',
                    'alg' => 'RS256',
                    'n' => $this->base64UrlEncode($details['rsa']['n']),
                    'e' => $this->base64UrlEncode($details['rsa']['e']),
                ]],
            ],
        ];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
