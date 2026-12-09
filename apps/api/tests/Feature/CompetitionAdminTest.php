<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Competition;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithCompetitions;
use Tests\Concerns\InteractsWithMosques;
use Tests\Concerns\InteractsWithRamadan;
use Tests\TestCase;

class CompetitionAdminTest extends TestCase
{
    use InteractsWithCompetitions;
    use InteractsWithMosques;
    use InteractsWithRamadan;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
    }

    public function test_manager_builds_and_publishes_a_competition(): void
    {
        $this->freezeSecond();
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');

        $id = $this->actingAsProfile($manager)->postJson("/api/v1/admin/mosques/{$mosque->id}/competitions", [
            'title' => 'مسابقة السيرة',
            'starts_at' => now()->addDay()->setTimezone('Asia/Riyadh')->toIso8601String(),
            'ends_at' => now()->addDays(2)->toIso8601String(),
            'max_attempts' => 2,
            'shuffle_options' => true,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.max_attempts', 2)
            ->assertJsonPath('data.starts_at', now()->addDay()->utc()->startOfSecond()->toIso8601String())
            ->json('data.id');

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/competitions/{$id}/publish")
            ->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_NOT_READY');

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/competitions/{$id}/questions", [
            'question_text' => 'في أي عام كانت الهجرة؟',
            'question_type' => 'single_choice',
            'points' => 2,
            'explanation' => 'السنة الأولى للهجرة.',
            'options' => [
                ['option_text' => '610م', 'is_correct' => false],
                ['option_text' => '622م', 'is_correct' => true],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.points', '2.00')
            ->assertJsonPath('data.options.1.is_correct', true);

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/competitions/{$id}/questions", [
            'question_text' => 'الصيام ركن من أركان الإسلام.',
            'question_type' => 'true_false',
            'options' => [['option_text' => 'صح', 'is_correct' => true], ['option_text' => 'خطأ', 'is_correct' => false]],
        ])->assertCreated()->assertJsonPath('data.display_order', 2);

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/competitions/{$id}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'scheduled')
            ->assertJsonPath('data.effective_status', 'scheduled')
            ->assertJsonPath('data.question_count', 2)
            ->assertJsonPath('data.questions.0.options.1.is_correct', true);

        $this->assertTrue(AuditLog::query()->where(['action' => 'competition.published', 'subject_id' => $id])->exists());
    }

    public function test_questions_need_exactly_one_correct_option(): void
    {
        [$manager, $competition] = $this->draft();
        $url = "/api/v1/admin/competitions/{$competition->id}/questions";

        $this->actingAsProfile($manager)->postJson($url, [
            'question_text' => 'سؤال',
            'question_type' => 'single_choice',
            'options' => [['option_text' => 'أ', 'is_correct' => true], ['option_text' => 'ب', 'is_correct' => true]],
        ])->assertUnprocessable()->assertJsonValidationErrors('options', 'error.details');

        $this->actingAsProfile($manager)->postJson($url, [
            'question_text' => 'سؤال',
            'question_type' => 'true_false',
            'options' => [
                ['option_text' => 'صح', 'is_correct' => true],
                ['option_text' => 'خطأ', 'is_correct' => false],
                ['option_text' => 'ربما', 'is_correct' => false],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('options', 'error.details');

        $this->actingAsProfile($manager)->postJson($url, [
            'question_text' => 'سؤال',
            'question_type' => 'single_choice',
            'options' => [['option_text' => 'أ', 'is_correct' => true]],
        ])->assertUnprocessable()->assertJsonValidationErrors('options', 'error.details');
    }

    public function test_competition_times_and_season_are_validated(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'mosque_admin');
        $foreignSeason = $this->season($this->mosque('Other'));

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/mosques/{$mosque->id}/competitions", [
            'title' => 'مسابقة',
            'starts_at' => '2027-02-10T20:00:00Z',
            'ends_at' => '2027-02-10T18:00:00Z',
        ])->assertUnprocessable()->assertJsonValidationErrors('ends_at', 'error.details');

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/mosques/{$mosque->id}/competitions", [
            'title' => 'مسابقة',
            'starts_at' => '2027-02-10T18:00:00Z',
            'ends_at' => '2027-02-10T20:00:00Z',
            'results_reveal_at' => '2027-02-10T19:00:00Z',
            'season_id' => $foreignSeason->id,
            'max_attempts' => 11,
        ])->assertUnprocessable()->assertJsonValidationErrors(['max_attempts'], 'error.details');

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/mosques/{$mosque->id}/competitions", [
            'title' => 'مسابقة',
            'starts_at' => '2027-02-10T18:00:00Z',
            'ends_at' => '2027-02-10T20:00:00Z',
            'results_reveal_at' => '2027-02-10T19:00:00Z',
            'season_id' => $foreignSeason->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['season_id', 'results_reveal_at'], 'error.details');
    }

    public function test_published_competitions_freeze_rules_and_questions(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $competition = $this->competition($mosque, 'scheduled', ['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)]);
        $question = $this->question($competition);

        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/competitions/{$competition->id}", ['max_attempts' => 3])
            ->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_LOCKED');
        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/competitions/{$competition->id}", ['title' => 'عنوان جديد'])
            ->assertOk()->assertJsonPath('data.title', 'عنوان جديد');

        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/questions/{$question->id}", ['points' => 5])
            ->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_LOCKED');
        $this->actingAsProfile($manager)->deleteJson("/api/v1/admin/questions/{$question->id}")
            ->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_LOCKED');

        // Before it starts, it can return to draft for corrections.
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/competitions/{$competition->id}/unpublish")
            ->assertOk()->assertJsonPath('data.status', 'draft');
        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/questions/{$question->id}", ['points' => 5])
            ->assertOk()->assertJsonPath('data.points', '5.00');
    }

    public function test_started_competitions_cannot_be_unpublished(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $competition = $this->competition($mosque);

        $this->actingAsProfile($manager)->getJson("/api/v1/admin/competitions/{$competition->id}")
            ->assertOk()->assertJsonPath('data.effective_status', 'open');
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/competitions/{$competition->id}/unpublish")
            ->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_STARTED');
    }

    public function test_results_follow_close_and_archive_ends_the_lifecycle(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $competition = $this->competition($mosque);
        $base = "/api/v1/admin/competitions/{$competition->id}";

        $this->actingAsProfile($manager)->postJson("{$base}/publish-results")
            ->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_NOT_CLOSED');
        $this->actingAsProfile($manager)->postJson("{$base}/archive")
            ->assertStatus(409)->assertJsonPath('error.code', 'INVALID_STATUS_TRANSITION');

        $this->actingAsProfile($manager)->postJson("{$base}/close")
            ->assertOk()->assertJsonPath('data.status', 'closed')->assertJsonPath('data.effective_status', 'closed');
        $this->actingAsProfile($manager)->postJson("{$base}/close")->assertOk();

        $this->actingAsProfile($manager)->postJson("{$base}/publish-results")
            ->assertOk()->assertJsonPath('data.status', 'results_published')->assertJsonPath('data.answers_revealed', true);
        $this->actingAsProfile($manager)->postJson("{$base}/archive")
            ->assertOk()->assertJsonPath('data.status', 'archived');
        $this->actingAsProfile($manager)->patchJson($base, ['title' => 'x'])
            ->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_ARCHIVED');

        foreach (['closed', 'results_published', 'archived'] as $event) {
            $this->assertTrue(AuditLog::query()->where(['action' => "competition.{$event}", 'subject_id' => $competition->id])->exists());
        }
    }

    public function test_window_end_allows_publishing_results_without_manual_close(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $competition = $this->competition($mosque, 'scheduled', ['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/competitions/{$competition->id}/publish-results")
            ->assertOk()->assertJsonPath('data.status', 'results_published');
    }

    public function test_questions_can_be_reordered_while_draft(): void
    {
        [$manager, $competition] = $this->draft();
        $first = $this->question($competition);
        $second = $this->question($competition);

        $this->actingAsProfile($manager)->putJson("/api/v1/admin/competitions/{$competition->id}/question-order", [
            'question_ids' => [$second->id, $first->id],
        ])->assertOk()->assertJsonPath('data.questions.0.id', $second->id);

        $this->actingAsProfile($manager)->putJson("/api/v1/admin/competitions/{$competition->id}/question-order", [
            'question_ids' => [$second->id],
        ])->assertStatus(409)->assertJsonPath('error.code', 'QUESTION_ORDER_MISMATCH');
    }

    public function test_staff_cannot_manage_other_mosques_competitions(): void
    {
        $manager = $this->profile();
        $mine = $this->mosque('Mine');
        $this->membership($manager, $mine, 'mosque_admin');
        $public = $this->competition($this->mosque('Public other'), 'draft');
        $private = $this->competition($this->mosque('Private other', 'pending'), 'draft');

        $this->actingAsProfile($manager)->getJson("/api/v1/admin/competitions/{$public->id}")->assertForbidden();
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/competitions/{$public->id}/publish")->assertForbidden();
        $this->actingAsProfile($manager)->getJson("/api/v1/admin/competitions/{$private->id}")->assertNotFound();
        $this->actingAsProfile($manager)->getJson("/api/v1/admin/mosques/{$public->mosque_id}/competitions")->assertForbidden();
        $this->withoutToken()->getJson("/api/v1/admin/competitions/{$public->id}")->assertUnauthorized();
    }

    public function test_staff_results_rank_participants_at_any_time(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $competition = $this->competition($mosque);
        $question = $this->question($competition);

        foreach ([[$this->profile('Earliest'), true, 10], [$this->profile('Later'), true, 5], [$this->profile('Wrong'), false, 1]] as [$user, $right, $minutesAgo]) {
            $attempt = $this->actingAsProfile($user)->postJson("/api/v1/competitions/{$competition->id}/attempts")->json('data.id');
            $this->travel(-$minutesAgo)->minutes();
            $this->actingAsProfile($user)->postJson("/api/v1/attempts/{$attempt}/submit", ['answers' => [
                ['question_id' => $question->id, 'selected_option_id' => $right ? $this->correctOption($question) : $this->wrongOption($question)],
            ]])->assertOk();
            $this->travelBack();
        }

        $this->actingAsProfile($manager)->getJson("/api/v1/admin/competitions/{$competition->id}/results")
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.submitted', 3)
            ->assertJsonPath('data.0.display_name', 'Earliest')
            ->assertJsonPath('data.1.display_name', 'Later')
            ->assertJsonPath('data.2.display_name', 'Wrong')
            ->assertJsonPath('data.2.rank', 3);
    }

    /** @return array{0: UserProfile, 1: Competition} */
    private function draft(): array
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');

        return [$manager, $this->competition($mosque, 'draft', ['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)])];
    }
}
