<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithMosques;
use Tests\Concerns\InteractsWithRamadan;
use Tests\TestCase;

class KhatmahPlanAdminTest extends TestCase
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

    public function test_manager_builds_a_non_uniform_schedule_and_publishes_it(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $season = $this->season($mosque, 'published');

        $planId = $this->actingAsProfile($manager)->postJson("/api/v1/admin/seasons/{$season->id}/khatmah-plans", [
            'name' => 'ختمة القيام',
        ])->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');

        // Day 1 has three rows (two prayers plus a custom reference) and day 2 one
        // row without a prayer slot: no fixed juz-per-prayer structure is assumed.
        $this->actingAsProfile($manager)->putJson("/api/v1/admin/khatmah-plans/{$planId}/schedule", ['items' => [
            ['day_number' => 1, 'prayer_slot' => 'isha', 'juz_start' => 1, 'juz_end' => 1],
            ['day_number' => 1, 'prayer_slot' => 'fajr', 'juz_start' => 2, 'juz_end' => 3, 'notes' => 'بعد الصلاة'],
            ['day_number' => 1, 'prayer_slot' => 'other', 'reading_reference' => 'سورة الملك'],
            ['day_number' => 2, 'juz_start' => 4, 'juz_end' => 6],
        ]])->assertOk()
            ->assertJsonCount(4, 'data.items')
            ->assertJsonPath('data.items.0.schedule_date', '2027-02-08')
            ->assertJsonPath('data.items.2.display_order', 2)
            ->assertJsonPath('data.items.3.schedule_date', '2027-02-09');

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/khatmah-plans/{$planId}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.season.id', $season->id);

        $this->assertTrue(AuditLog::query()->where(['action' => 'khatmah_plan.published', 'subject_id' => $planId])->exists());
    }

    public function test_schedule_items_are_validated_against_the_season(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $plan = $this->plan($this->season($mosque));

        $this->actingAsProfile($manager)->putJson("/api/v1/admin/khatmah-plans/{$plan->id}/schedule", ['items' => [
            ['day_number' => 31, 'juz_start' => 1, 'juz_end' => 1],
            ['day_number' => 1, 'juz_start' => 5, 'juz_end' => 4],
            ['day_number' => 1, 'juz_start' => 0, 'juz_end' => 31],
            ['day_number' => 2],
            ['day_number' => 3, 'juz_start' => 1],
            ['day_number' => 4, 'prayer_slot' => 'midnight', 'reading_reference' => 'x'],
            ['day_number' => 5, 'display_order' => 1, 'reading_reference' => 'a'],
            ['day_number' => 5, 'display_order' => 1, 'reading_reference' => 'b'],
            ['day_number' => 6, 'reading_reference' => str_repeat('آ', 201)],
        ]])->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => [
                'items.0.day_number',
                'items.1.juz_end',
                'items.2.juz_start',
                'items.2.juz_end',
                'items.3.reading_reference',
                'items.4.juz_end',
                'items.5.prayer_slot',
                'items.7.display_order',
                'items.8.reading_reference',
            ]]]);

        $this->assertSame(0, $plan->items()->count());
    }

    public function test_replacing_the_schedule_is_atomic_and_needs_a_draft_plan(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $plan = $this->plan($this->season($mosque), 'draft', [['day_number' => 1, 'juz_start' => 1, 'juz_end' => 1]]);
        $url = "/api/v1/admin/khatmah-plans/{$plan->id}";

        $this->actingAsProfile($manager)->putJson("{$url}/schedule", ['items' => [
            ['day_number' => 3, 'juz_start' => 3, 'juz_end' => 3],
        ]])->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.day_number', 3);

        $this->actingAsProfile($manager)->postJson("{$url}/publish")->assertOk();
        $this->actingAsProfile($manager)->putJson("{$url}/schedule", ['items' => []])
            ->assertStatus(409)->assertJsonPath('error.code', 'KHATMAH_PLAN_PUBLISHED');

        $this->actingAsProfile($manager)->postJson("{$url}/unpublish")
            ->assertOk()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.published_at', null);
        $this->actingAsProfile($manager)->putJson("{$url}/schedule", ['items' => []])
            ->assertOk()->assertJsonCount(0, 'data.items');
    }

    public function test_publishing_requires_items_and_only_one_published_plan_per_season(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $season = $this->season($mosque, 'published');
        $empty = $this->plan($season);
        $this->plan($season, 'published', [['day_number' => 1, 'juz_start' => 1, 'juz_end' => 1]]);
        $second = $this->plan($season, 'draft', [['day_number' => 1, 'juz_start' => 1, 'juz_end' => 2]]);

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/khatmah-plans/{$empty->id}/publish")
            ->assertStatus(409)->assertJsonPath('error.code', 'KHATMAH_PLAN_EMPTY');
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/khatmah-plans/{$second->id}/publish")
            ->assertStatus(409)->assertJsonPath('error.code', 'KHATMAH_PLAN_ALREADY_PUBLISHED');
    }

    public function test_plans_of_archived_seasons_are_read_only(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $plan = $this->plan($this->season($mosque, 'archived'), 'published', [['day_number' => 1, 'juz_start' => 1, 'juz_end' => 1]]);
        $url = "/api/v1/admin/khatmah-plans/{$plan->id}";

        $this->actingAsProfile($manager)->getJson($url)->assertOk()->assertJsonCount(1, 'data.items');
        $this->actingAsProfile($manager)->patchJson($url, ['name' => 'x'])
            ->assertStatus(409)->assertJsonPath('error.code', 'SEASON_ARCHIVED');
        $this->actingAsProfile($manager)->postJson("{$url}/unpublish")
            ->assertStatus(409)->assertJsonPath('error.code', 'SEASON_ARCHIVED');
        $this->actingAsProfile($manager)->putJson("{$url}/schedule", ['items' => []])->assertStatus(409);
    }

    public function test_only_staff_with_khatmah_permission_of_that_mosque_manage_plans(): void
    {
        $mosqueA = $this->mosque('A');
        $plan = $this->plan($this->season($mosqueA));
        $adminB = $this->profile();
        $this->membership($adminB, $this->mosque('B'), 'mosque_admin');
        $revoked = $this->profile();
        $this->membership($revoked, $mosqueA, 'content_manager', 'revoked');
        $url = "/api/v1/admin/khatmah-plans/{$plan->id}";

        foreach ([$adminB, $revoked, $this->profile()] as $user) {
            $this->actingAsProfile($user)->getJson($url)->assertForbidden();
            $this->actingAsProfile($user)->putJson("{$url}/schedule", ['items' => []])->assertForbidden();
            $this->actingAsProfile($user)->postJson("{$url}/publish")->assertForbidden();
        }

        $this->withoutToken()->getJson($url)->assertUnauthorized();
    }
}
