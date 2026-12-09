<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Modules\Notifications\Application\DeviceTokenRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithAnnouncements;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class DeviceTokenTest extends TestCase
{
    use InteractsWithAnnouncements;
    use InteractsWithMosques;
    use RefreshDatabase;

    private const TOKEN = 'dX1a2b3c4d5e6f:APA91bHun4MxP5egoKMwt2KZFBaFUH-1RYqx';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
    }

    public function test_user_registers_a_device_token_without_it_being_echoed(): void
    {
        $user = $this->profile();

        $response = $this->actingAsProfile($user)->postJson('/api/v1/device-tokens', [
            'token' => self::TOKEN,
            'platform' => 'android',
        ])->assertCreated()->assertJsonPath('data.platform', 'android');

        $this->assertStringNotContainsString(self::TOKEN, $response->getContent());
        $this->assertDatabaseHas('device_tokens', ['token' => self::TOKEN, 'user_profile_id' => $user->id, 'revoked_at' => null]);

        // Registering again refreshes the same row.
        $this->actingAsProfile($user)->postJson('/api/v1/device-tokens', ['token' => self::TOKEN, 'platform' => 'android'])
            ->assertOk()->assertJsonPath('data.id', $response->json('data.id'));
        $this->assertSame(1, DeviceToken::query()->count());
    }

    public function test_a_token_moves_to_the_account_that_registers_it_last(): void
    {
        $first = $this->profile('First');
        $second = $this->profile('Second');
        $this->deviceToken($first, self::TOKEN, revoked: true);

        $this->actingAsProfile($second)->postJson('/api/v1/device-tokens', ['token' => self::TOKEN, 'platform' => 'ios'])
            ->assertOk();

        $token = DeviceToken::query()->where('token', self::TOKEN)->sole();
        $this->assertSame($second->id, $token->user_profile_id);
        $this->assertSame('ios', $token->platform);
        $this->assertNull($token->revoked_at);
    }

    public function test_only_the_most_recent_devices_stay_active(): void
    {
        $user = $this->profile();
        for ($i = 0; $i < DeviceTokenRegistry::MAX_ACTIVE_PER_USER; $i++) {
            $this->travel(1)->minutes();
            $this->deviceToken($user, 'old-token-'.$i.'-'.Str::random(20));
        }
        $this->travel(1)->minutes();

        $this->actingAsProfile($user)->postJson('/api/v1/device-tokens', ['token' => self::TOKEN, 'platform' => 'web'])->assertCreated();

        $this->assertSame(DeviceTokenRegistry::MAX_ACTIVE_PER_USER, DeviceToken::query()->active()->count());
        $this->assertNotNull(DeviceToken::query()->where('token', 'like', 'old-token-0-%')->sole()->revoked_at);
        $this->assertNull(DeviceToken::query()->where('token', self::TOKEN)->sole()->revoked_at);
    }

    public function test_user_unregisters_only_their_own_tokens(): void
    {
        $owner = $this->profile();
        $other = $this->profile();
        $token = $this->deviceToken($owner);

        $this->actingAsProfile($other)->deleteJson("/api/v1/device-tokens/{$token->id}")->assertNotFound();
        $this->assertNull($token->fresh()->revoked_at);

        $this->actingAsProfile($owner)->deleteJson("/api/v1/device-tokens/{$token->id}")->assertNoContent();
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->actingAsProfile($owner)->deleteJson("/api/v1/device-tokens/{$token->id}")->assertNoContent();
    }

    public function test_validation_and_authentication(): void
    {
        $user = $this->profile();

        $this->postJson('/api/v1/device-tokens', ['token' => self::TOKEN, 'platform' => 'android'])->assertUnauthorized();

        $this->actingAsProfile($user)->postJson('/api/v1/device-tokens', [])
            ->assertStatus(422)->assertJsonValidationErrors(['token', 'platform'], 'error.details');
        $this->actingAsProfile($user)->postJson('/api/v1/device-tokens', ['token' => self::TOKEN, 'platform' => 'windows'])
            ->assertStatus(422)->assertJsonValidationErrors(['platform'], 'error.details');
        $this->actingAsProfile($user)->postJson('/api/v1/device-tokens', ['token' => 'short', 'platform' => 'android'])
            ->assertStatus(422)->assertJsonValidationErrors(['token'], 'error.details');
        $this->actingAsProfile($user)->postJson('/api/v1/device-tokens', ['token' => str_repeat('a', 30).' <script>', 'platform' => 'android'])
            ->assertStatus(422)->assertJsonValidationErrors(['token'], 'error.details');

        $this->assertSame(0, DeviceToken::query()->count());
    }
}
