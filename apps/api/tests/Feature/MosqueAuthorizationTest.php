<?php

namespace Tests\Feature;

use App\Models\Mosque;
use App\Models\MosqueMembership;
use App\Models\PlatformRole;
use App\Models\Role;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

class MosqueAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_mosque_admin_permissions_are_limited_to_their_active_membership(): void
    {
        $user = $this->profile();
        $mosqueA = $this->mosque('A');
        $mosqueB = $this->mosque('B');
        $this->membership($user, $mosqueA, 'mosque_admin');

        $this->assertTrue(Gate::forUser($user)->allows('update', $mosqueA));
        $this->assertTrue(Gate::forUser($user)->allows('manageMembers', $mosqueA));
        $this->assertFalse(Gate::forUser($user)->allows('update', $mosqueB));
        $this->assertFalse(Gate::forUser($user)->allows('manageMembers', $mosqueB));
    }

    public function test_content_manager_receives_only_content_permissions(): void
    {
        $user = $this->profile();
        $mosque = $this->mosque('Content');
        $this->membership($user, $mosque, 'content_manager');

        $this->assertTrue(Gate::forUser($user)->allows('manageKhatmah', $mosque));
        $this->assertTrue(Gate::forUser($user)->allows('manageCompetitions', $mosque));
        $this->assertTrue(Gate::forUser($user)->allows('publishAnnouncements', $mosque));
        $this->assertFalse(Gate::forUser($user)->allows('manageMembers', $mosque));
        $this->assertFalse(Gate::forUser($user)->allows('update', $mosque));
    }

    public function test_revoked_membership_does_not_authorize_actions(): void
    {
        $user = $this->profile();
        $mosque = $this->mosque('Revoked');
        $this->membership($user, $mosque, 'mosque_admin', 'revoked');

        $this->assertFalse(Gate::forUser($user)->allows('update', $mosque));
    }

    public function test_user_without_a_membership_cannot_manage_a_mosque(): void
    {
        $user = $this->profile();
        $mosque = $this->mosque('No Membership');

        $this->assertFalse(Gate::forUser($user)->allows('update', $mosque));
        $this->assertFalse(Gate::forUser($user)->allows('manageMembers', $mosque));
    }

    public function test_platform_admin_role_is_independent_of_mosque_membership(): void
    {
        $user = $this->profile();
        $mosque = $this->mosque('Platform');
        $platformRole = PlatformRole::query()->where('code', 'platform_admin')->firstOrFail();
        $user->platformRoles()->attach($platformRole->getKey());

        $this->assertTrue(Gate::forUser($user)->allows('update', $mosque));
        $this->assertTrue(Gate::forUser($user)->allows('manageMembers', $mosque));
    }

    public function test_platform_admin_bootstrap_requires_explicit_confirmation(): void
    {
        $user = $this->profile();

        $this->artisan('forgex:grant-platform-admin', [
            'authUserId' => $user->auth_user_id,
        ])->assertExitCode(1);
        $this->assertFalse($user->hasPlatformRole('platform_admin'));

        $this->artisan('forgex:grant-platform-admin', [
            'authUserId' => $user->auth_user_id,
            '--confirm' => true,
        ])->assertExitCode(0);
        $this->assertTrue($user->fresh()->hasPlatformRole('platform_admin'));
    }

    public function test_user_can_have_different_roles_in_different_mosques(): void
    {
        $user = $this->profile();
        $mosqueA = $this->mosque('Multi A');
        $mosqueB = $this->mosque('Multi B');
        $this->membership($user, $mosqueA, 'mosque_admin');
        $this->membership($user, $mosqueB, 'content_manager');

        $this->assertTrue(Gate::forUser($user)->allows('manageMembers', $mosqueA));
        $this->assertFalse(Gate::forUser($user)->allows('manageMembers', $mosqueB));
        $this->assertTrue(Gate::forUser($user)->allows('manageKhatmah', $mosqueB));
    }

    private function profile(): UserProfile
    {
        return UserProfile::query()->create([
            'auth_user_id' => (string) Str::uuid(),
            'display_name' => 'Test user',
            'preferred_locale' => 'ar',
        ]);
    }

    private function mosque(string $name): Mosque
    {
        return Mosque::query()->create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'status' => 'active',
        ]);
    }

    private function membership(
        UserProfile $user,
        Mosque $mosque,
        string $roleCode,
        string $status = 'active',
    ): MosqueMembership {
        $role = Role::query()->where('code', $roleCode)->firstOrFail();

        return MosqueMembership::query()->create([
            'mosque_id' => $mosque->getKey(),
            'user_profile_id' => $user->getKey(),
            'role_id' => $role->getKey(),
            'status' => $status,
        ]);
    }
}
