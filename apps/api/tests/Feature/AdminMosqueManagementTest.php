<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Mosque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class AdminMosqueManagementTest extends TestCase
{
    use InteractsWithMosques;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
    }

    public function test_anonymous_callers_are_rejected_before_mosque_lookup(): void
    {
        $this->getJson('/api/v1/admin/mosques')->assertUnauthorized();
        $this->postJson('/api/v1/admin/mosques', ['name' => 'X'])->assertUnauthorized();
        // An unknown id must not be distinguishable from a known one.
        $this->patchJson('/api/v1/admin/mosques/'.Str::uuid(), ['name' => 'X'])->assertUnauthorized();
        $this->patchJson('/api/v1/admin/mosques/'.$this->mosque('Known')->id, ['name' => 'X'])->assertUnauthorized();
    }

    public function test_platform_admin_creates_mosque_with_generated_slug_and_audit_entry(): void
    {
        $admin = $this->platformAdmin();

        $response = $this->actingAsProfile($admin)->postJson('/api/v1/admin/mosques', [
            'name' => 'Al Noor Mosque',
            'city' => 'Riyadh',
            'timezone' => 'Asia/Riyadh',
            'status' => 'active',
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'al-noor-mosque')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.country_code', 'SA');

        $this->assertContains('mosque.update', $response->json('data.my_permissions'));

        $mosqueId = $response->json('data.id');
        $this->assertDatabaseHas('mosques', ['id' => $mosqueId, 'created_by' => $admin->id]);
        $this->assertTrue(AuditLog::query()->where([
            'action' => 'mosque.created',
            'subject_id' => $mosqueId,
            'actor_user_profile_id' => $admin->id,
        ])->exists());

        $this->actingAsProfile($admin)->postJson('/api/v1/admin/mosques', ['name' => 'Al Noor Mosque'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');
        $this->assertSame(2, Mosque::query()->where('slug', 'like', 'al-noor-mosque%')->count());
    }

    public function test_arabic_only_names_receive_a_safe_generated_slug(): void
    {
        $response = $this->actingAsProfile($this->platformAdmin())
            ->postJson('/api/v1/admin/mosques', ['name' => 'مسجد الرحمة'])
            ->assertCreated();

        $this->assertMatchesRegularExpression('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $response->json('data.slug'));
    }

    public function test_only_platform_admins_can_create_mosques(): void
    {
        $mosqueAdmin = $this->profile();
        $this->membership($mosqueAdmin, $this->mosque('Existing'), 'mosque_admin');

        $this->actingAsProfile($mosqueAdmin)->postJson('/api/v1/admin/mosques', ['name' => 'Mine'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');
        $this->actingAsProfile($this->profile())->postJson('/api/v1/admin/mosques', ['name' => 'Mine'])
            ->assertForbidden();
    }

    public function test_create_validates_input(): void
    {
        $taken = $this->mosque('Taken');

        $this->actingAsProfile($this->platformAdmin())->postJson('/api/v1/admin/mosques', [
            'slug' => $taken->slug,
            'timezone' => 'Mars/Olympus',
            'country_code' => 'sa',
            'latitude' => 120,
            'status' => 'archived',
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['name', 'slug', 'timezone', 'country_code', 'latitude', 'longitude', 'status']]]);
    }

    public function test_mosque_admin_updates_own_mosque_but_not_another(): void
    {
        $adminA = $this->profile();
        $mosqueA = $this->mosque('Mosque A');
        $mosqueB = $this->mosque('Mosque B');
        $pendingC = $this->mosque('Mosque C', 'pending');
        $this->membership($adminA, $mosqueA, 'mosque_admin');

        $this->actingAsProfile($adminA)->patchJson("/api/v1/admin/mosques/{$mosqueA->id}", [
            'description' => 'Updated',
            'public_phone' => '+966 11 000 0000',
        ])->assertOk()->assertJsonPath('data.description', 'Updated');

        $this->actingAsProfile($adminA)->patchJson("/api/v1/admin/mosques/{$mosqueB->id}", ['description' => 'Hijack'])
            ->assertForbidden();
        $this->actingAsProfile($adminA)->getJson("/api/v1/admin/mosques/{$mosqueB->id}")->assertForbidden();
        // A private (non-active) mosque the caller has no role in is not revealed.
        $this->actingAsProfile($adminA)->patchJson("/api/v1/admin/mosques/{$pendingC->id}", ['description' => 'x'])
            ->assertNotFound();
        $this->actingAsProfile($adminA)->getJson("/api/v1/admin/mosques/{$pendingC->id}")->assertNotFound();

        $this->assertNull($mosqueB->fresh()->description);
        $this->assertTrue(AuditLog::query()->where(['action' => 'mosque.updated', 'subject_id' => $mosqueA->id])->exists());
    }

    public function test_content_manager_and_worshipper_cannot_update_mosque_profile(): void
    {
        $mosque = $this->mosque('Mosque');
        $contentManager = $this->profile();
        $this->membership($contentManager, $mosque, 'content_manager');

        $this->actingAsProfile($contentManager)->getJson("/api/v1/admin/mosques/{$mosque->id}")->assertOk();
        $this->actingAsProfile($contentManager)->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['name' => 'X'])
            ->assertForbidden();
        $this->actingAsProfile($this->profile())->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['name' => 'X'])
            ->assertForbidden();
    }

    public function test_status_changes_are_restricted_to_platform_admins_and_valid_transitions(): void
    {
        $platform = $this->platformAdmin();
        $mosqueAdmin = $this->profile();
        $mosque = $this->mosque('Lifecycle');
        $this->membership($mosqueAdmin, $mosque, 'mosque_admin');

        $this->actingAsProfile($mosqueAdmin)->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['status' => 'suspended'])
            ->assertForbidden();

        $this->actingAsProfile($platform)->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['status' => 'suspended'])
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended');
        $this->assertTrue(AuditLog::query()->where(['action' => 'mosque.status_changed', 'subject_id' => $mosque->id])->exists());

        // Suspended mosques are read-only for staff.
        $this->actingAsProfile($mosqueAdmin)->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['name' => 'Renamed'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'MOSQUE_NOT_EDITABLE');

        $this->actingAsProfile($platform)->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['status' => 'pending'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION');

        $this->actingAsProfile($platform)->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['status' => 'archived'])
            ->assertOk();
        $this->actingAsProfile($platform)->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['name' => 'Revived'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'MOSQUE_ARCHIVED');
    }

    public function test_partial_update_keeps_omitted_fields(): void
    {
        $mosque = $this->mosque('Located', 'active', ['latitude' => 21.4225, 'longitude' => 39.8262, 'city' => 'Makkah']);

        $this->actingAsProfile($this->platformAdmin())->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['description' => 'New'])
            ->assertOk()
            ->assertJsonPath('data.latitude', 21.4225)
            ->assertJsonPath('data.city', 'Makkah');
    }

    public function test_slug_cannot_be_changed_after_creation(): void
    {
        $mosque = $this->mosque('Stable');

        $this->actingAsProfile($this->platformAdmin())->patchJson("/api/v1/admin/mosques/{$mosque->id}", ['slug' => 'new-slug'])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['slug']]]);
    }

    public function test_admin_listing_is_scoped_to_memberships_with_per_mosque_permissions(): void
    {
        $user = $this->profile();
        $adminOf = $this->mosque('Alpha');
        $contentOf = $this->mosque('Beta', 'pending');
        $revokedOf = $this->mosque('Gamma');
        $this->mosque('Delta');
        $this->membership($user, $adminOf, 'mosque_admin');
        $this->membership($user, $contentOf, 'content_manager');
        $this->membership($user, $revokedOf, 'mosque_admin', 'revoked');

        $response = $this->actingAsProfile($user)->getJson('/api/v1/admin/mosques')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Alpha')
            ->assertJsonPath('data.1.name', 'Beta')
            ->assertJsonPath('data.1.status', 'pending');

        $this->assertContains('members.manage', $response->json('data.0.my_permissions'));
        $this->assertNotContains('members.manage', $response->json('data.1.my_permissions'));
        $this->assertContains('khatmah.manage', $response->json('data.1.my_permissions'));

        $this->actingAsProfile($this->platformAdmin())->getJson('/api/v1/admin/mosques?status=active')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_me_reports_platform_admin_flag(): void
    {
        $this->actingAsProfile($this->platformAdmin())->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.is_platform_admin', true);
        $this->actingAsProfile($this->profile())->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.is_platform_admin', false);
    }
}
