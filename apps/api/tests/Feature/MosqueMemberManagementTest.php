<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class MosqueMemberManagementTest extends TestCase
{
    use InteractsWithMosques;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
    }

    public function test_mosque_admin_lists_members_without_private_contact_data(): void
    {
        $admin = $this->profile('Admin A');
        $mosque = $this->mosque('Mosque A');
        $this->membership($admin, $mosque, 'mosque_admin');
        $staff = $this->profile('Imam');
        $staff->update(['phone_e164' => '+966500000000']);
        $this->membership($staff, $mosque, 'content_manager');

        $response = $this->actingAsProfile($admin)->getJson("/api/v1/admin/mosques/{$mosque->id}/members")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'status', 'role' => ['code', 'name'], 'user' => ['id', 'display_name']]]]);

        $this->assertStringNotContainsString('+966500000000', $response->getContent());
        $this->assertStringNotContainsString($staff->auth_user_id, $response->getContent());
    }

    public function test_admin_of_another_mosque_cannot_access_member_data(): void
    {
        $adminB = $this->profile();
        $mosqueA = $this->mosque('Mosque A');
        $mosqueB = $this->mosque('Mosque B');
        $this->membership($adminB, $mosqueB, 'mosque_admin');

        $this->actingAsProfile($adminB)->getJson("/api/v1/admin/mosques/{$mosqueA->id}/members")->assertForbidden();
        $this->actingAsProfile($adminB)->postJson("/api/v1/admin/mosques/{$mosqueA->id}/members", [
            'user_profile_id' => $adminB->id,
            'role_code' => 'mosque_admin',
        ])->assertForbidden();
    }

    public function test_content_manager_cannot_manage_members(): void
    {
        $contentManager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($contentManager, $mosque, 'content_manager');

        $this->actingAsProfile($contentManager)->getJson("/api/v1/admin/mosques/{$mosque->id}/members")->assertForbidden();
        $this->actingAsProfile($contentManager)->postJson("/api/v1/admin/mosques/{$mosque->id}/members", [
            'user_profile_id' => $contentManager->id,
            'role_code' => 'mosque_admin',
        ])->assertForbidden();
    }

    public function test_admin_assigns_an_existing_profile_and_duplicates_conflict(): void
    {
        $admin = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($admin, $mosque, 'mosque_admin');
        $newStaff = $this->profile('New staff');

        $response = $this->actingAsProfile($admin)->postJson("/api/v1/admin/mosques/{$mosque->id}/members", [
            'user_profile_id' => $newStaff->id,
            'role_code' => 'content_manager',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.role.code', 'content_manager')
            ->assertJsonPath('data.user.display_name', 'New staff');

        $this->assertTrue(AuditLog::query()->where([
            'action' => 'membership.created',
            'subject_id' => $response->json('data.id'),
            'mosque_id' => $mosque->id,
        ])->exists());

        $this->actingAsProfile($admin)->postJson("/api/v1/admin/mosques/{$mosque->id}/members", [
            'user_profile_id' => $newStaff->id,
            'role_code' => 'content_manager',
        ])->assertStatus(409)->assertJsonPath('error.code', 'MEMBERSHIP_EXISTS');
    }

    public function test_assignment_requires_an_existing_profile_and_mosque_role(): void
    {
        $admin = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($admin, $mosque, 'mosque_admin');

        $this->actingAsProfile($admin)->postJson("/api/v1/admin/mosques/{$mosque->id}/members", [
            'user_profile_id' => (string) Str::uuid(),
            'role_code' => 'platform_admin',
        ])->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['user_profile_id', 'role_code']]]);
    }

    public function test_admin_revokes_membership_and_revoked_member_loses_access(): void
    {
        $admin = $this->profile();
        $staff = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($admin, $mosque, 'mosque_admin');
        $membership = $this->membership($staff, $mosque, 'mosque_admin');

        $this->actingAsProfile($staff)->getJson("/api/v1/admin/mosques/{$mosque->id}/members")->assertOk();

        $this->actingAsProfile($admin)->patchJson("/api/v1/admin/mosques/{$mosque->id}/members/{$membership->id}", [
            'status' => 'revoked',
        ])->assertOk()->assertJsonPath('data.status', 'revoked');

        $this->actingAsProfile($staff)->getJson("/api/v1/admin/mosques/{$mosque->id}/members")->assertForbidden();
        $this->assertTrue(AuditLog::query()->where(['action' => 'membership.updated', 'subject_id' => $membership->id])->exists());
    }

    public function test_admin_cannot_modify_own_membership(): void
    {
        $admin = $this->profile();
        $mosque = $this->mosque('Mosque');
        $membership = $this->membership($admin, $mosque, 'mosque_admin');

        $this->actingAsProfile($admin)->patchJson("/api/v1/admin/mosques/{$mosque->id}/members/{$membership->id}", [
            'status' => 'revoked',
        ])->assertStatus(409)->assertJsonPath('error.code', 'CANNOT_MODIFY_OWN_MEMBERSHIP');
    }

    public function test_membership_from_another_mosque_cannot_be_modified_through_this_mosque(): void
    {
        $admin = $this->profile();
        $mosqueA = $this->mosque('Mosque A');
        $mosqueB = $this->mosque('Mosque B');
        $this->membership($admin, $mosqueA, 'mosque_admin');
        $foreign = $this->membership($this->profile(), $mosqueB, 'mosque_admin');

        $this->actingAsProfile($admin)->patchJson("/api/v1/admin/mosques/{$mosqueA->id}/members/{$foreign->id}", [
            'status' => 'revoked',
        ])->assertNotFound();

        $this->assertSame('active', $foreign->fresh()->status);
    }

    public function test_platform_admin_can_assign_the_first_mosque_admin(): void
    {
        $mosque = $this->mosque('New', 'pending');
        $future = $this->profile();

        $this->actingAsProfile($this->platformAdmin())->postJson("/api/v1/admin/mosques/{$mosque->id}/members", [
            'user_profile_id' => $future->id,
            'role_code' => 'mosque_admin',
        ])->assertCreated();

        $this->actingAsProfile($future)->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['description' => 'Ready'])
            ->assertOk();
    }
}
