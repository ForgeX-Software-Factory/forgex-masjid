<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionAttempt;
use App\Models\UserProfile;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithAnnouncements;
use Tests\Concerns\InteractsWithCompetitions;
use Tests\Concerns\InteractsWithMosques;
use Tests\Concerns\InteractsWithRamadan;
use Tests\TestCase;

/**
 * N+1 guard: every list endpoint must run the same number of queries whether
 * it returns a few rows or many.
 */
class QueryCountTest extends TestCase
{
    use InteractsWithAnnouncements;
    use InteractsWithCompetitions;
    use InteractsWithMosques;
    use InteractsWithRamadan;
    use RefreshDatabase;

    private const FEW = 2;

    private const MANY = 9;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
    }

    public function test_public_directory_and_followed_mosques(): void
    {
        $user = $this->profile();
        $this->assertStableQueries(
            function (int $n) use ($user): void {
                for ($i = 0; $i < $n; $i++) {
                    $mosque = $this->mosque("Mosque {$n} {$i}");
                    $this->follow($user, $mosque);
                }
            },
            fn () => $this->flushHeaders()->getJson('/api/v1/mosques?per_page=50')->assertOk(),
            fn () => $this->actingAsProfile($user)->getJson('/api/v1/me/mosques')->assertOk(),
        );
    }

    public function test_managed_mosques_and_members(): void
    {
        $manager = $this->profile();
        $team = $this->mosque('Team');
        $this->membership($manager, $team, 'mosque_admin');

        $this->assertStableQueries(
            function (int $n) use ($manager, $team): void {
                for ($i = 0; $i < $n; $i++) {
                    $this->membership($manager, $this->mosque("Managed {$n} {$i}"), 'content_manager');
                    $this->membership($this->profile("Member {$n} {$i}"), $team, 'content_manager');
                }
            },
            fn () => $this->actingAsProfile($manager)->getJson('/api/v1/admin/mosques?per_page=50')->assertOk(),
            fn () => $this->actingAsProfile($manager)->getJson("/api/v1/admin/mosques/{$team->id}/members")->assertOk(),
        );
    }

    public function test_competition_and_announcement_lists(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'mosque_admin');

        $this->assertStableQueries(
            function (int $n) use ($mosque): void {
                for ($i = 0; $i < $n; $i++) {
                    $this->question($this->competition($mosque));
                    $this->announcement($mosque);
                    $this->season($mosque, 'published', ['label' => "Season {$n} {$i}", 'hijri_year' => 1400 + $n * 10 + $i]);
                }
            },
            fn () => $this->flushHeaders()->getJson("/api/v1/mosques/{$mosque->slug}/competitions")->assertOk(),
            fn () => $this->flushHeaders()->getJson("/api/v1/mosques/{$mosque->slug}/announcements")->assertOk(),
            fn () => $this->flushHeaders()->getJson("/api/v1/mosques/{$mosque->slug}/ramadan-seasons")->assertOk(),
            fn () => $this->actingAsProfile($manager)->getJson("/api/v1/admin/mosques/{$mosque->id}/competitions")->assertOk(),
            fn () => $this->actingAsProfile($manager)->getJson("/api/v1/admin/mosques/{$mosque->id}/announcements")->assertOk(),
            fn () => $this->actingAsProfile($manager)->getJson("/api/v1/admin/mosques/{$mosque->id}/seasons")->assertOk(),
        );
    }

    public function test_competition_detail_results_and_leaderboard(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'mosque_admin');
        $competition = $this->competition($mosque, 'results_published', [
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);

        $this->assertStableQueries(
            function (int $n) use ($competition): void {
                for ($i = 0; $i < $n; $i++) {
                    $this->question($competition);
                    $this->submittedAttempt($competition, $this->profile("Participant {$n} {$i}"));
                }
            },
            fn () => $this->flushHeaders()->getJson("/api/v1/competitions/{$competition->id}")->assertOk(),
            fn () => $this->flushHeaders()->getJson("/api/v1/competitions/{$competition->id}/leaderboard")->assertOk(),
            fn () => $this->actingAsProfile($manager)->getJson("/api/v1/admin/competitions/{$competition->id}")->assertOk(),
            fn () => $this->actingAsProfile($manager)->getJson("/api/v1/admin/competitions/{$competition->id}/results")->assertOk(),
        );
    }

    public function test_khatmah_schedule(): void
    {
        $mosque = $this->mosque('Mosque');
        $season = $this->season($mosque, 'published');
        $plan = null;

        $this->assertStableQueries(
            function (int $n) use ($season, &$plan): void {
                $plan?->delete();
                $items = [];
                for ($day = 1; $day <= $n; $day++) {
                    $items[] = ['day_number' => $day, 'juz_start' => $day, 'juz_end' => $day];
                }
                $plan = $this->plan($season, 'published', $items);
            },
            fn () => $this->flushHeaders()->getJson("/api/v1/mosques/{$mosque->slug}/ramadan-seasons/{$season->id}/khatmah")->assertOk(),
        );
    }

    /**
     * Seeds FEW rows, measures each request, seeds up to MANY, and measures again.
     *
     * @param  Closure(int): void  $seed
     * @param  Closure(): TestResponse  ...$requests
     */
    private function assertStableQueries(Closure $seed, Closure ...$requests): void
    {
        $seed(self::FEW);
        $few = array_map(fn (Closure $request): int => $this->countQueries($request), $requests);

        $seed(self::MANY);
        $many = array_map(fn (Closure $request): int => $this->countQueries($request), $requests);

        $this->assertSame($few, $many, 'Query counts grew with the number of rows (N+1).');
    }

    private function countQueries(Closure $request): int
    {
        $request(); // Warm up per-request caches (e.g. JWKS, permissions seed lookups).
        DB::flushQueryLog();
        DB::enableQueryLog();
        $request();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    private function submittedAttempt(Competition $competition, UserProfile $user): void
    {
        $attempt = new CompetitionAttempt;
        $attempt->competition_id = $competition->id;
        $attempt->user_profile_id = $user->id;
        $attempt->attempt_number = 1;
        $attempt->status = 'submitted';
        $attempt->started_at = now()->subDays(2);
        $attempt->submitted_at = now()->subDays(2)->addMinutes(random_int(1, 500));
        $attempt->score = random_int(0, 10);
        $attempt->max_score = 10;
        $attempt->save();
    }
}
