<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class MosqueFollowTest extends TestCase
{
    use InteractsWithMosques;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
    }

    public function test_anonymous_users_cannot_follow_or_list_follows(): void
    {
        $mosque = $this->mosque('Al Noor');

        $this->postJson("/api/v1/mosques/{$mosque->id}/follow")->assertUnauthorized();
        $this->deleteJson("/api/v1/mosques/{$mosque->id}/follow")->assertUnauthorized();
        $this->getJson('/api/v1/me/mosques')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_user_can_follow_multiple_mosques_idempotently(): void
    {
        $user = $this->profile();
        $first = $this->mosque('First');
        $second = $this->mosque('Second');

        $this->actingAsProfile($user)->postJson("/api/v1/mosques/{$first->id}/follow")
            ->assertOk()
            ->assertJsonPath('data.following', true);
        $this->actingAsProfile($user)->postJson("/api/v1/mosques/{$first->id}/follow")->assertOk();
        $this->actingAsProfile($user)->postJson("/api/v1/mosques/{$second->id}/follow")->assertOk();

        $this->assertSame(2, DB::table('mosque_follows')->where('user_profile_id', $user->id)->count());

        $this->actingAsProfile($user)->getJson('/api/v1/me/mosques')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'slug', 'name', 'followed_at']], 'meta', 'links']);
    }

    public function test_user_can_unfollow_idempotently(): void
    {
        $user = $this->profile();
        $mosque = $this->mosque('Al Noor');
        $this->actingAsProfile($user)->postJson("/api/v1/mosques/{$mosque->id}/follow")->assertOk();

        $this->actingAsProfile($user)->deleteJson("/api/v1/mosques/{$mosque->id}/follow")->assertNoContent();
        $this->actingAsProfile($user)->deleteJson("/api/v1/mosques/{$mosque->id}/follow")->assertNoContent();

        $this->actingAsProfile($user)->getJson('/api/v1/me/mosques')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_non_public_or_unknown_mosques_cannot_be_followed(): void
    {
        $user = $this->profile();
        $pending = $this->mosque('Pending', 'pending');

        $this->actingAsProfile($user)->postJson("/api/v1/mosques/{$pending->id}/follow")
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');
        $this->actingAsProfile($user)->postJson('/api/v1/mosques/'.Str::uuid().'/follow')->assertNotFound();
        $this->actingAsProfile($user)->postJson('/api/v1/mosques/not-a-uuid/follow')->assertNotFound();
    }

    public function test_followed_list_is_private_to_the_user_and_hides_suspended_mosques(): void
    {
        $alice = $this->profile('Alice');
        $bob = $this->profile('Bob');
        $shared = $this->mosque('Shared');
        $later = $this->mosque('Later Suspended');

        $this->actingAsProfile($alice)->postJson("/api/v1/mosques/{$shared->id}/follow")->assertOk();
        $this->actingAsProfile($alice)->postJson("/api/v1/mosques/{$later->id}/follow")->assertOk();
        $later->update(['status' => 'suspended']);

        $this->actingAsProfile($alice)->getJson('/api/v1/me/mosques')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $shared->id);

        $this->actingAsProfile($bob)->getJson('/api/v1/me/mosques')->assertOk()->assertJsonCount(0, 'data');
    }
}
