<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithMosques;
use Tests\Concerns\InteractsWithRamadan;
use Tests\TestCase;

class RamadanSeasonAdminTest extends TestCase
{
    use InteractsWithMosques;
    use InteractsWithRamadan;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
    }

    public function test_content_manager_creates_a_draft_season_with_the_mosque_timezone(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque', 'active', ['timezone' => 'Africa/Cairo']);
        $this->membership($manager, $mosque, 'content_manager');

        $response = $this->actingAsProfile($manager)->postJson("/api/v1/admin/mosques/{$mosque->id}/seasons", [
            'label' => 'رمضان 1448',
            'hijri_year' => 1448,
            'start_date' => '2027-02-08',
            'end_date' => '2027-03-09',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.timezone', 'Africa/Cairo')
            ->assertJsonPath('data.day_count', 30);

        $this->assertTrue(AuditLog::query()->where([
            'action' => 'ramadan_season.created',
            'subject_id' => $response->json('data.id'),
        ])->exists());
    }

    public function test_season_input_is_validated(): void
    {
        $admin = $this->platformAdmin();
        $mosque = $this->mosque('Mosque');

        $this->actingAsProfile($admin)->postJson("/api/v1/admin/mosques/{$mosque->id}/seasons", [
            'start_date' => '2027-03-09',
            'end_date' => '2027-02-08',
            'timezone' => 'Nowhere/City',
            'hijri_year' => 99,
        ])->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['label', 'end_date', 'timezone', 'hijri_year']]]);

        $this->actingAsProfile($admin)->postJson("/api/v1/admin/mosques/{$mosque->id}/seasons", [
            'label' => 'Too long',
            'start_date' => '2027-01-01',
            'end_date' => '2027-04-01',
        ])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['end_date']]]);
    }

    public function test_staff_cannot_manage_seasons_of_another_mosque(): void
    {
        $adminB = $this->profile();
        $mosqueA = $this->mosque('A');
        $mosqueB = $this->mosque('B');
        $this->membership($adminB, $mosqueB, 'mosque_admin');
        $seasonA = $this->season($mosqueA);

        $this->actingAsProfile($adminB)->getJson("/api/v1/admin/mosques/{$mosqueA->id}/seasons")->assertForbidden();
        $this->actingAsProfile($adminB)->postJson("/api/v1/admin/mosques/{$mosqueA->id}/seasons", [
            'label' => 'x', 'start_date' => '2027-02-08', 'end_date' => '2027-03-09',
        ])->assertForbidden();
        $this->actingAsProfile($adminB)->getJson("/api/v1/admin/seasons/{$seasonA->id}")->assertForbidden();
        $this->actingAsProfile($adminB)->patchJson("/api/v1/admin/seasons/{$seasonA->id}", ['label' => 'x'])->assertForbidden();
        $this->actingAsProfile($this->profile())->getJson("/api/v1/admin/seasons/{$seasonA->id}")->assertForbidden();
    }

    public function test_season_lifecycle_locks_dates_once_published_and_everything_once_archived(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $season = $this->season($mosque);
        $url = "/api/v1/admin/seasons/{$season->id}";

        $this->actingAsProfile($manager)->patchJson($url, ['status' => 'archived'])
            ->assertStatus(409)->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION');

        $this->actingAsProfile($manager)->patchJson($url, ['status' => 'published'])
            ->assertOk()->assertJsonPath('data.status', 'published');

        $this->actingAsProfile($manager)->patchJson($url, ['label' => 'رمضان المبارك 1448'])
            ->assertOk()->assertJsonPath('data.label', 'رمضان المبارك 1448');

        $this->actingAsProfile($manager)->patchJson($url, ['end_date' => '2027-03-08'])
            ->assertStatus(409)->assertJsonPath('error.code', 'SEASON_DATES_LOCKED');

        $this->actingAsProfile($manager)->patchJson($url, ['status' => 'draft'])
            ->assertStatus(409)->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION');

        $this->actingAsProfile($manager)->patchJson($url, ['status' => 'archived'])->assertOk();

        $this->actingAsProfile($manager)->patchJson($url, ['label' => 'x'])
            ->assertStatus(409)->assertJsonPath('error.code', 'SEASON_ARCHIVED');
        $this->actingAsProfile($manager)->postJson("{$url}/khatmah-plans", ['name' => 'x'])
            ->assertStatus(409)->assertJsonPath('error.code', 'SEASON_ARCHIVED');

        $this->assertSame(2, AuditLog::query()->where([
            'action' => 'ramadan_season.status_changed',
            'subject_id' => $season->id,
        ])->count());
    }

    public function test_overlapping_published_seasons_need_platform_approval(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'mosque_admin');
        $this->season($mosque, 'published');
        $overlapping = $this->season($mosque, 'draft', ['start_date' => '2027-03-01', 'end_date' => '2027-03-20']);
        // A published season at another mosque never conflicts.
        $this->season($this->mosque('Other'), 'published', ['start_date' => '2027-03-01', 'end_date' => '2027-03-20']);
        $url = "/api/v1/admin/seasons/{$overlapping->id}";

        $this->actingAsProfile($manager)->patchJson($url, ['status' => 'published'])
            ->assertStatus(409)->assertJsonPath('error.code', 'SEASON_OVERLAP');

        $this->actingAsProfile($manager)->patchJson($url, ['status' => 'published', 'allow_overlap' => true])
            ->assertForbidden();

        $this->actingAsProfile($this->platformAdmin())->patchJson($url, ['status' => 'published', 'allow_overlap' => true])
            ->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_changing_draft_dates_recomputes_schedule_dates_and_protects_existing_days(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $season = $this->season($mosque);
        $plan = $this->plan($season, 'draft', [
            ['day_number' => 2, 'juz_start' => 2, 'juz_end' => 2],
            ['day_number' => 30, 'juz_start' => 30, 'juz_end' => 30],
        ]);
        $url = "/api/v1/admin/seasons/{$season->id}";

        $this->actingAsProfile($manager)->patchJson($url, ['end_date' => '2027-03-01'])
            ->assertStatus(409)->assertJsonPath('error.code', 'SCHEDULE_OUTSIDE_SEASON');

        $this->actingAsProfile($manager)->patchJson($url, ['start_date' => '2027-02-09', 'end_date' => '2027-03-10'])
            ->assertOk();

        $this->assertSame(
            ['2027-02-10', '2027-03-10'],
            $plan->items()->get()->map(fn ($item) => $item->schedule_date->format('Y-m-d'))->all(),
        );
    }

    public function test_season_listing_and_detail_include_plans(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $old = $this->season($mosque, 'archived', ['label' => 'رمضان 1447', 'start_date' => '2026-02-18', 'end_date' => '2026-03-19']);
        $current = $this->season($mosque, 'published');
        $this->plan($current);

        $this->actingAsProfile($manager)->getJson("/api/v1/admin/mosques/{$mosque->id}/seasons")
            ->assertOk()
            ->assertJsonPath('data.0.id', $current->id)
            ->assertJsonPath('data.1.id', $old->id);

        $this->actingAsProfile($manager)->getJson("/api/v1/admin/seasons/{$current->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.plans')
            ->assertJsonPath('data.plans.0.status', 'draft');
    }
}
