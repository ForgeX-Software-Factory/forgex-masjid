<?php

namespace Tests\Feature;

use App\Models\KhatmahPlan;
use App\Models\KhatmahScheduleItem;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithMosques;
use Tests\Concerns\InteractsWithRamadan;
use Tests\TestCase;

class KhatmahAyahRangeTest extends TestCase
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

    public function test_surah_list_is_public_and_has_no_ayah_text(): void
    {
        $response = $this->getJson('/api/v1/quran/surahs')
            ->assertOk()
            ->assertJsonCount(114, 'data')
            ->assertJsonPath('data.1.number', 2)
            ->assertJsonPath('data.1.ayah_count', 286)
            ->assertJsonPath('meta.total_ayahs', 6236);

        $this->assertSame(['number', 'name', 'ayah_count', 'revelation'], array_keys($response->json('data.0')));
        $response->assertJsonPath('data.0.revelation', 'meccan')->assertJsonPath('data.1.revelation', 'medinan');
        $this->assertStringContainsString('max-age=86400', (string) $response->headers->get('Cache-Control'));
    }

    public function test_rows_store_exact_ayah_ranges_and_derive_the_juz(): void
    {
        [$manager, $plan] = $this->managedPlan();

        $response = $this->actingAsProfile($manager)->putJson("/api/v1/admin/khatmah-plans/{$plan->id}/schedule", ['items' => [
            // A client-sent juz range is replaced by the one derived from the ayahs.
            ['day_number' => 1, 'prayer_slot' => 'isha', 'ayah_start' => ['surah' => 1, 'ayah' => 1], 'ayah_end' => ['surah' => 2, 'ayah' => 141], 'juz_start' => 9, 'juz_end' => 9],
            ['day_number' => 2, 'prayer_slot' => 'isha', 'ayah_start' => ['surah' => 2, 'ayah' => 142], 'ayah_end' => ['surah' => 3, 'ayah' => 92]],
            ['day_number' => 3, 'reading_reference' => 'مراجعة'],
        ]])->assertOk();

        $response
            ->assertJsonPath('data.items.0.juz_start', 1)
            ->assertJsonPath('data.items.0.juz_end', 1)
            ->assertJsonPath('data.items.0.ayah_range.start', ['surah' => 1, 'ayah' => 1, 'surah_name' => 'سُورَةُ ٱلْفَاتِحَةِ', 'revelation' => 'meccan'])
            ->assertJsonPath('data.items.0.ayah_range.end.surah', 2)
            ->assertJsonPath('data.items.0.ayah_range.end.ayah', 141)
            ->assertJsonPath('data.items.0.ayah_range.ayah_count', 148)
            ->assertJsonPath('data.items.1.juz_start', 2)
            ->assertJsonPath('data.items.1.juz_end', 3)
            ->assertJsonPath('data.items.2.ayah_range', null)
            ->assertJsonPath('data.coverage.covered_ayahs', 148 + 237)
            ->assertJsonPath('data.coverage.is_complete', false)
            ->assertJsonPath('data.coverage.gaps.0.start.surah', 3)
            ->assertJsonPath('data.coverage.gaps.0.start.ayah', 93)
            ->assertJsonPath('data.coverage.gaps.0.end.surah', 114)
            ->assertJsonPath('data.coverage.overlaps', []);

        $this->assertSame([1, 148], KhatmahScheduleItem::query()->where('day_number', 1)->first(['ayah_start', 'ayah_end'])->only(['ayah_start', 'ayah_end']) |> array_values(...));
    }

    public function test_invalid_ranges_are_rejected(): void
    {
        [$manager, $plan] = $this->managedPlan();

        $response = $this->actingAsProfile($manager)->putJson("/api/v1/admin/khatmah-plans/{$plan->id}/schedule", ['items' => [
            ['day_number' => 1, 'ayah_start' => ['surah' => 2, 'ayah' => 287], 'ayah_end' => ['surah' => 3, 'ayah' => 1]],
            ['day_number' => 2, 'ayah_start' => ['surah' => 3, 'ayah' => 10], 'ayah_end' => ['surah' => 2, 'ayah' => 5]],
            ['day_number' => 3, 'ayah_start' => ['surah' => 1, 'ayah' => 1]],
            ['day_number' => 4, 'ayah_start' => ['surah' => 115, 'ayah' => 1], 'ayah_end' => ['surah' => 115, 'ayah' => 2]],
            ['day_number' => 5, 'ayah_start' => ['surah' => 1, 'ayah' => 1, 'text' => 'x'], 'ayah_end' => ['surah' => 1, 'ayah' => 7]],
        ]])->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => [
                'items.0.ayah_start.ayah',
                'items.1.ayah_end',
                'items.2.ayah_end',
                'items.3.ayah_start.surah',
                'items.4.ayah_start',
            ]]]);
        $this->assertSame('Surah 2 has 286 ayahs.', $response->json('error.details')['items.0.ayah_start.ayah'][0]);

        $this->assertSame(0, KhatmahScheduleItem::query()->count());
    }

    public function test_balanced_distribution_is_proposed_without_saving(): void
    {
        [$manager, $plan] = $this->managedPlan();

        $rows = $this->actingAsProfile($manager)->postJson("/api/v1/admin/khatmah-plans/{$plan->id}/schedule/distribution", [
            'days' => 15,
            'sessions' => ['fajr', 'isha'],
            'unit' => 'hizb_quarter',
        ])->assertOk()->assertJsonCount(30, 'data')->json('data');

        $this->assertSame(['day_number' => 1, 'prayer_slot' => 'fajr', 'display_order' => 1], array_intersect_key($rows[0], array_flip(['day_number', 'prayer_slot', 'display_order'])));
        $this->assertSame(['surah' => 1, 'ayah' => 1], $rows[0]['ayah_start']);
        $this->assertSame(['surah' => 2, 'ayah' => 141], $rows[0]['ayah_end']);
        $this->assertSame(['day_number' => 15, 'prayer_slot' => 'isha'], ['day_number' => $rows[29]['day_number'], 'prayer_slot' => $rows[29]['prayer_slot']]);
        $this->assertSame(['surah' => 114, 'ayah' => 6], $rows[29]['ayah_end']);
        $this->assertSame(0, KhatmahScheduleItem::query()->count());

        // The proposal can be saved as is and then covers the whole Qur'an once.
        $items = array_map(fn (array $row): array => array_intersect_key($row, array_flip(['day_number', 'prayer_slot', 'display_order', 'ayah_start', 'ayah_end'])), $rows);
        $this->actingAsProfile($manager)->putJson("/api/v1/admin/khatmah-plans/{$plan->id}/schedule", ['items' => $items])
            ->assertOk()
            ->assertJsonPath('data.coverage.covered_ayahs', 6236)
            ->assertJsonPath('data.coverage.is_complete', true);
    }

    public function test_distribution_is_validated_and_mosque_scoped(): void
    {
        [$manager, $plan] = $this->managedPlan();

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/khatmah-plans/{$plan->id}/schedule/distribution", [
            'first_day' => 20, 'days' => 15, 'sessions' => ['isha', 'isha'], 'unit' => 'juz',
        ])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['sessions.0', 'unit']]]);

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/khatmah-plans/{$plan->id}/schedule/distribution", [
            'first_day' => 20, 'days' => 15, 'sessions' => ['isha'],
        ])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['days']]]);

        $outsider = $this->profile();
        $this->membership($outsider, $this->mosque('Other'), 'content_manager');
        $this->actingAsProfile($outsider)->postJson("/api/v1/admin/khatmah-plans/{$plan->id}/schedule/distribution", [
            'days' => 30, 'sessions' => ['isha'],
        ])->assertForbidden();
    }

    public function test_public_schedule_includes_ayah_ranges(): void
    {
        $mosque = $this->mosque('Al Noor');
        $season = $this->season($mosque, 'published');
        $this->plan($season, 'published', [
            ['day_number' => 1, 'prayer_slot' => 'isha', 'ayah_start' => 1, 'ayah_end' => 148, 'juz_start' => 1, 'juz_end' => 1],
        ]);

        $this->getJson("/api/v1/mosques/{$mosque->slug}/ramadan-seasons/{$season->id}/khatmah")
            ->assertOk()
            ->assertJsonPath('data.items.0.ayah_range.start.surah_name', 'سُورَةُ ٱلْفَاتِحَةِ')
            ->assertJsonPath('data.items.0.ayah_range.end.surah_name', 'سُورَةُ البَقَرَةِ')
            ->assertJsonPath('data.items.0.ayah_range.end.ayah', 141)
            ->assertJsonPath('data.items.0.ayah_range.end.revelation', 'medinan')
            ->assertJsonMissingPath('data.items.0.ayah_range.start.text')
            ->assertJsonMissingPath('data.coverage');
    }

    public function test_opening_and_closing_ayah_text_is_served_verbatim_when_enabled(): void
    {
        config(['quran.text.enabled' => true]);
        $mosque = $this->mosque('Al Noor');
        $season = $this->season($mosque, 'published');
        // 2:1 is the first ayah after a surah-opening basmala; it must not carry it.
        $this->plan($season, 'published', [
            ['day_number' => 1, 'prayer_slot' => 'isha', 'ayah_start' => 8, 'ayah_end' => 148, 'juz_start' => 1, 'juz_end' => 1],
        ]);

        $response = $this->getJson("/api/v1/mosques/{$mosque->slug}/ramadan-seasons/{$season->id}/khatmah")->assertOk();

        // Compared with the vendored file itself so no Qur'anic text is retyped here.
        $source = simplexml_load_file(resource_path('quran/tanzil/quran-uthmani.xml'));
        $verbatim = fn (int $surah, int $ayah): string => (string) $source->xpath("/quran/sura[@index={$surah}]/aya[@index={$ayah}]/@text")[0];
        $this->assertSame($verbatim(2, 1), $response->json('data.items.0.ayah_range.start.text'));
        $this->assertSame($verbatim(2, 141), $response->json('data.items.0.ayah_range.end.text'));
        $this->assertStringNotContainsString((string) $source->xpath('/quran/sura[@index=2]/aya[@index=1]/@bismillah')[0], $response->json('data.items.0.ayah_range.start.text'));
    }

    public function test_proposals_and_coverage_never_carry_ayah_text(): void
    {
        config(['quran.text.enabled' => true]);
        [$manager, $plan] = $this->managedPlan();

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/khatmah-plans/{$plan->id}/schedule/distribution", [
            'days' => 30, 'sessions' => ['isha'],
        ])->assertOk()->assertJsonMissingPath('data.0.ayah_range.start.text');
    }

    /** @return array{0: UserProfile, 1: KhatmahPlan} */
    private function managedPlan(): array
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');

        return [$manager, $this->plan($this->season($mosque))];
    }
}
