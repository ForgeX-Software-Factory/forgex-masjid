<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithMosques;
use Tests\Concerns\InteractsWithRamadan;
use Tests\TestCase;

class PublicKhatmahTest extends TestCase
{
    use InteractsWithMosques;
    use InteractsWithRamadan;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_public_seasons_include_published_and_archived_history_but_not_drafts(): void
    {
        $mosque = $this->mosque('Al Noor');
        $archived = $this->season($mosque, 'archived', ['label' => 'رمضان 1447', 'start_date' => '2026-02-18', 'end_date' => '2026-03-19']);
        $published = $this->season($mosque, 'published');
        $this->season($mosque, 'draft', ['label' => 'Draft', 'start_date' => '2028-01-28', 'end_date' => '2028-02-26']);

        $this->getJson("/api/v1/mosques/{$mosque->slug}/ramadan-seasons")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $published->id)
            ->assertJsonPath('data.1.id', $archived->id)
            ->assertJsonPath('data.1.status', 'archived');
    }

    public function test_public_khatmah_returns_only_the_published_plan(): void
    {
        $mosque = $this->mosque('Al Noor');
        $season = $this->season($mosque, 'published');
        $this->plan($season, 'draft', [['day_number' => 1, 'reading_reference' => 'DRAFT ONLY']]);
        $plan = $this->plan($season, 'published', [
            ['day_number' => 1, 'prayer_slot' => 'isha', 'juz_start' => 1, 'juz_end' => 1],
            ['day_number' => 2, 'prayer_slot' => 'isha', 'juz_start' => 2, 'juz_end' => 2],
        ]);

        $response = $this->getJson("/api/v1/mosques/{$mosque->slug}/ramadan-seasons/{$season->id}/khatmah")
            ->assertOk()
            ->assertJsonPath('data.plan.id', $plan->id)
            ->assertJsonPath('data.season.timezone', 'Asia/Riyadh')
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.1.schedule_date', '2027-02-09')
            ->assertJsonMissingPath('data.plan.status')
            ->assertJsonMissingPath('data.plan.created_by');

        $this->assertStringNotContainsString('DRAFT ONLY', $response->getContent());
    }

    public function test_unpublished_or_foreign_content_is_not_found(): void
    {
        $mosque = $this->mosque('Al Noor');
        $draftSeason = $this->season($mosque, 'draft');
        $this->plan($draftSeason, 'published', [['day_number' => 1, 'juz_start' => 1, 'juz_end' => 1]]);
        $seasonWithoutPlan = $this->season($mosque, 'published', ['start_date' => '2028-01-28', 'end_date' => '2028-02-26']);
        $this->plan($seasonWithoutPlan, 'draft', [['day_number' => 1, 'juz_start' => 1, 'juz_end' => 1]]);
        $otherSeason = $this->season($this->mosque('Other'), 'published');
        $this->plan($otherSeason, 'published', [['day_number' => 1, 'juz_start' => 1, 'juz_end' => 1]]);
        $suspended = $this->mosque('Suspended', 'suspended');
        $suspendedSeason = $this->season($suspended, 'published');

        foreach ([
            "/api/v1/mosques/{$mosque->slug}/ramadan-seasons/{$draftSeason->id}/khatmah",
            "/api/v1/mosques/{$mosque->slug}/ramadan-seasons/{$seasonWithoutPlan->id}/khatmah",
            // A season of another mosque cannot be read through this mosque's slug.
            "/api/v1/mosques/{$mosque->slug}/ramadan-seasons/{$otherSeason->id}/khatmah",
            "/api/v1/mosques/{$mosque->slug}/ramadan-seasons/".Str::uuid().'/khatmah',
            "/api/v1/mosques/{$suspended->slug}/ramadan-seasons",
            "/api/v1/mosques/{$suspended->slug}/ramadan-seasons/{$suspendedSeason->id}/khatmah",
        ] as $url) {
            $this->getJson($url)->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
        }
    }

    public function test_archived_seasons_remain_readable_as_history(): void
    {
        $mosque = $this->mosque('Al Noor');
        $season = $this->season($mosque, 'archived', ['start_date' => '2026-02-18', 'end_date' => '2026-03-19']);
        $this->plan($season, 'published', [['day_number' => 1, 'juz_start' => 1, 'juz_end' => 1]]);

        $this->getJson("/api/v1/mosques/{$mosque->slug}/ramadan-seasons/{$season->id}/khatmah")
            ->assertOk()
            ->assertJsonPath('data.season.status', 'archived')
            ->assertJsonPath('data.items.0.schedule_date', '2026-02-18');
    }

    public function test_today_follows_the_season_timezone_not_utc(): void
    {
        $mosque = $this->mosque('Al Noor');
        $season = $this->season($mosque, 'published');
        $this->plan($season, 'published', [['day_number' => 1, 'juz_start' => 1, 'juz_end' => 1]]);
        $url = "/api/v1/mosques/{$mosque->slug}/ramadan-seasons/{$season->id}/khatmah";

        // 2027-02-07 20:30 UTC is 23:30 in Riyadh: the season has not started.
        Carbon::setTestNow(Carbon::parse('2027-02-07T20:30:00Z'));
        $this->getJson($url)
            ->assertJsonPath('data.season.today.date', '2027-02-07')
            ->assertJsonPath('data.season.today.day_number', null);

        // 21:30 UTC on the same UTC day is 00:30 on 2027-02-08 in Riyadh: day 1.
        Carbon::setTestNow(Carbon::parse('2027-02-07T21:30:00Z'));
        $this->getJson($url)
            ->assertJsonPath('data.season.today.date', '2027-02-08')
            ->assertJsonPath('data.season.today.day_number', 1);

        Carbon::setTestNow(Carbon::parse('2027-03-09T12:00:00Z'));
        $this->getJson($url)->assertJsonPath('data.season.today.day_number', 30);
    }
}
