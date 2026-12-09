<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionAttempt;
use App\Models\CompetitionQuestion;
use App\Models\UserProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithCompetitions;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class CompetitionParticipationTest extends TestCase
{
    use InteractsWithCompetitions;
    use InteractsWithMosques;
    use RefreshDatabase;

    /** Keys and values that must never reach participants before reveal. */
    private const LEAK_MARKERS = ['is_correct', 'correct_option_id', 'explanation', self::SECRET_EXPLANATION, '"score"', 'max_score'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
    }

    public function test_participant_answers_and_submits_with_server_side_scoring(): void
    {
        [$competition, $q1, $q2] = $this->openCompetition();
        $user = $this->profile();

        $start = $this->start($user, $competition)->assertCreated()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.attempt_number', 1)
            ->assertJsonCount(2, 'data.questions')
            ->assertJsonCount(3, 'data.questions.0.options');
        $this->assertNoLeak($start);
        $attempt = $start->json('data.id');

        $saved = $this->actingAsProfile($user)->putJson("/api/v1/attempts/{$attempt}/answers", ['answers' => [
            ['question_id' => $q1->id, 'selected_option_id' => $this->correctOption($q1)],
        ]])->assertOk()->assertJsonPath('data.questions.0.selected_option_id', $this->correctOption($q1));
        $this->assertNoLeak($saved);

        $submitted = $this->actingAsProfile($user)->postJson("/api/v1/attempts/{$attempt}/submit", ['answers' => [
            ['question_id' => $q2->id, 'selected_option_id' => $this->wrongOption($q2)],
        ]])->assertOk()->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.results_available', false);
        $this->assertNoLeak($submitted);

        $stored = CompetitionAttempt::query()->findOrFail($attempt);
        $this->assertSame('2.00', $stored->score);
        $this->assertSame('5.00', $stored->max_score);
        $this->assertNotNull($stored->submitted_at);

        // Submitting again is idempotent; saving after submission is refused.
        $this->actingAsProfile($user)->postJson("/api/v1/attempts/{$attempt}/submit")->assertOk()->assertJsonPath('data.status', 'submitted');
        $this->actingAsProfile($user)->putJson("/api/v1/attempts/{$attempt}/answers", ['answers' => [
            ['question_id' => $q2->id, 'selected_option_id' => $this->correctOption($q2)],
        ]])->assertStatus(409)->assertJsonPath('error.code', 'ATTEMPT_ALREADY_SUBMITTED');
        $this->assertSame('2.00', CompetitionAttempt::query()->findOrFail($attempt)->score);
    }

    public function test_client_cannot_claim_correctness_or_use_foreign_options(): void
    {
        [$competition, $q1] = $this->openCompetition();
        $other = $this->question($this->competition($this->mosque('Other')));
        $user = $this->profile();
        $attempt = $this->start($user, $competition)->json('data.id');

        $this->actingAsProfile($user)->putJson("/api/v1/attempts/{$attempt}/answers", ['answers' => [
            ['question_id' => $q1->id, 'selected_option_id' => $this->wrongOption($q1), 'is_correct' => true],
        ]])->assertUnprocessable();

        $this->actingAsProfile($user)->putJson("/api/v1/attempts/{$attempt}/answers", ['answers' => [
            ['question_id' => $q1->id, 'selected_option_id' => $this->correctOption($other)],
        ]])->assertUnprocessable()->assertJsonValidationErrors('answers.0.selected_option_id', 'error.details');

        $this->actingAsProfile($user)->putJson("/api/v1/attempts/{$attempt}/answers", ['answers' => [
            ['question_id' => $other->id, 'selected_option_id' => $this->correctOption($other)],
        ]])->assertUnprocessable()->assertJsonValidationErrors('answers.0.question_id', 'error.details');

        $this->actingAsProfile($user)->postJson("/api/v1/attempts/{$attempt}/submit", ['score' => 100])->assertOk();
        $this->assertSame('0.00', CompetitionAttempt::query()->findOrFail($attempt)->score);
    }

    public function test_attempt_limits_are_enforced(): void
    {
        [$competition, $q1] = $this->openCompetition(['max_attempts' => 2]);
        $user = $this->profile();

        $first = $this->start($user, $competition)->assertCreated()->json('data.id');
        // Starting again resumes the unfinished attempt instead of creating another.
        $this->start($user, $competition)->assertOk()->assertJsonPath('data.id', $first);
        $this->actingAsProfile($user)->postJson("/api/v1/attempts/{$first}/submit")->assertOk();

        $second = $this->start($user, $competition)->assertCreated()->assertJsonPath('data.attempt_number', 2)->json('data.id');
        $this->actingAsProfile($user)->postJson("/api/v1/attempts/{$second}/submit")->assertOk();

        $this->start($user, $competition)->assertStatus(409)->assertJsonPath('error.code', 'ATTEMPT_LIMIT_REACHED');
        $this->assertSame(2, CompetitionAttempt::query()->where('user_profile_id', $user->id)->count());
    }

    public function test_database_rejects_duplicate_attempts_from_concurrent_requests(): void
    {
        [$competition] = $this->openCompetition(['max_attempts' => 3]);
        $user = $this->profile();
        $existing = $this->start($user, $competition)->json('data.id');

        // A second unfinished attempt (a lost race) is refused by the partial unique index.
        try {
            $this->insertAttempt($competition, $user, 2, 'in_progress');
            $this->fail('A second in-progress attempt was accepted.');
        } catch (UniqueConstraintViolationException) {
            // Expected.
        }

        // So is a duplicate attempt number.
        try {
            $this->insertAttempt($competition, $user, 1, 'submitted');
            $this->fail('A duplicate attempt number was accepted.');
        } catch (UniqueConstraintViolationException) {
            // Expected.
        }

        $this->start($user, $competition)->assertOk()->assertJsonPath('data.id', $existing);
        $this->assertSame(1, CompetitionAttempt::query()->where('user_profile_id', $user->id)->count());
    }

    public function test_windows_use_server_time(): void
    {
        $mosque = $this->mosque('Mosque');
        $upcoming = $this->competition($mosque, 'scheduled', ['starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
        $this->question($upcoming);
        [$open, $q1] = $this->openCompetition();
        $user = $this->profile();

        $this->start($user, $upcoming)->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_NOT_OPEN');

        $attempt = $this->start($user, $open)->json('data.id');
        $this->travel(2)->hours();

        $this->actingAsProfile($user)->postJson("/api/v1/attempts/{$attempt}/submit", ['answers' => [
            ['question_id' => $q1->id, 'selected_option_id' => $this->correctOption($q1)],
        ]])->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_NOT_OPEN');
        $this->assertNull(CompetitionAttempt::query()->findOrFail($attempt)->score);
    }

    public function test_closing_early_stops_participation(): void
    {
        [$competition] = $this->openCompetition();
        $user = $this->profile();
        $attempt = $this->start($user, $competition)->json('data.id');

        $competition->forceFill(['status' => 'closed', 'closed_at' => now()])->save();

        $this->actingAsProfile($user)->postJson("/api/v1/attempts/{$attempt}/submit")
            ->assertStatus(409)->assertJsonPath('error.code', 'COMPETITION_NOT_OPEN');
    }

    public function test_attempts_are_private_to_their_owner(): void
    {
        [$competition] = $this->openCompetition();
        $owner = $this->profile();
        $attempt = $this->start($owner, $competition)->json('data.id');
        $intruder = $this->profile();

        $this->actingAsProfile($intruder)->getJson("/api/v1/attempts/{$attempt}")->assertNotFound();
        $this->actingAsProfile($intruder)->putJson("/api/v1/attempts/{$attempt}/answers", ['answers' => []])->assertNotFound();
        $this->actingAsProfile($intruder)->postJson("/api/v1/attempts/{$attempt}/submit")->assertNotFound();
        $this->withoutToken()->postJson("/api/v1/competitions/{$competition->id}/attempts")->assertUnauthorized();
    }

    public function test_drafts_archived_and_private_mosque_competitions_are_not_found(): void
    {
        $user = $this->profile();
        $draft = $this->competition($this->mosque('Mosque'), 'draft');
        $archived = $this->competition($this->mosque('Mosque 2'), 'archived');
        $private = $this->competition($this->mosque('Suspended', 'suspended'));

        foreach ([$draft, $archived, $private] as $competition) {
            $this->getJson("/api/v1/competitions/{$competition->id}")->assertNotFound();
            $this->start($user, $competition)->assertNotFound();
        }
    }

    public function test_public_definition_hides_questions_until_reveal(): void
    {
        [$competition] = $this->openCompetition();

        $response = $this->getJson("/api/v1/competitions/{$competition->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.question_count', 2)
            ->assertJsonPath('data.results_available', false)
            ->assertJsonMissingPath('data.questions');
        $this->assertNoLeak($response);
        $this->assertStringNotContainsString('سؤال 1', $response->getContent());

        $this->getJson("/api/v1/mosques/{$competition->mosque->slug}/competitions")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $competition->id);
        $this->getJson("/api/v1/competitions/{$competition->id}/leaderboard")
            ->assertStatus(409)->assertJsonPath('error.code', 'RESULTS_NOT_PUBLISHED');
    }

    public function test_results_appear_only_after_publication_and_reveal_time(): void
    {
        [$competition, $q1, $q2] = $this->openCompetition(['results_reveal_at' => now()->addDays(2), 'ends_at' => now()->addHour()]);
        $alice = $this->profile('Alice');
        $bob = $this->profile('Bob');

        $bobAttempt = $this->start($bob, $competition)->json('data.id');
        $this->actingAsProfile($bob)->postJson("/api/v1/attempts/{$bobAttempt}/submit", ['answers' => [
            ['question_id' => $q1->id, 'selected_option_id' => $this->correctOption($q1)],
        ]])->assertOk();
        $this->travel(1)->minutes();
        $aliceAttempt = $this->start($alice, $competition)->json('data.id');
        $this->actingAsProfile($alice)->postJson("/api/v1/attempts/{$aliceAttempt}/submit", ['answers' => [
            ['question_id' => $q1->id, 'selected_option_id' => $this->correctOption($q1)],
            ['question_id' => $q2->id, 'selected_option_id' => $this->correctOption($q2)],
        ]])->assertOk();

        $this->travel(2)->hours();
        $competition->forceFill(['status' => 'results_published', 'results_published_at' => now()])->save();

        // Published, but the reveal time has not come yet.
        $this->assertNoLeak($this->actingAsProfile($alice)->getJson("/api/v1/attempts/{$aliceAttempt}")->assertOk());
        $this->getJson("/api/v1/competitions/{$competition->id}/leaderboard")->assertStatus(409);
        $this->actingAsProfile($alice)->getJson("/api/v1/competitions/{$competition->id}/my-result")
            ->assertOk()->assertJsonPath('data.results_available', false)->assertJsonPath('data.best', null)
            ->assertJsonMissingPath('data.attempts.0.score');

        $this->travel(2)->days();

        $this->actingAsProfile($alice)->getJson("/api/v1/attempts/{$aliceAttempt}")
            ->assertOk()
            ->assertJsonPath('data.score', '5.00')
            ->assertJsonPath('data.questions.0.correct_option_id', $this->correctOption($q1))
            ->assertJsonPath('data.questions.0.is_correct', true)
            ->assertJsonPath('data.questions.0.explanation', self::SECRET_EXPLANATION);

        $this->getJson("/api/v1/competitions/{$competition->id}")
            ->assertOk()->assertJsonPath('data.questions.1.correct_option_id', $this->correctOption($q2));

        $board = $this->getJson("/api/v1/competitions/{$competition->id}/leaderboard")
            ->assertOk()
            ->assertJsonPath('meta.participants', 2)
            ->assertJsonPath('data.0.display_name', 'Alice')
            ->assertJsonPath('data.0.score', '5.00')
            ->assertJsonPath('data.1.display_name', 'Bob')
            ->assertJsonPath('data.1.rank', 2);
        $this->assertStringNotContainsString($alice->id, $board->getContent());

        $this->actingAsProfile($bob)->getJson("/api/v1/competitions/{$competition->id}/my-result")
            ->assertOk()
            ->assertJsonPath('data.best.rank', 2)
            ->assertJsonPath('data.attempts.0.score', '2.00');
    }

    public function test_ties_are_broken_by_earlier_submission_using_each_users_best_attempt(): void
    {
        [$competition, $q1, $q2] = $this->openCompetition(['max_attempts' => 2]);
        $early = $this->profile('Early');
        $late = $this->profile('Late');

        // Early: first attempt scores 2, second (later) attempt scores 5.
        $this->submitWith($early, $competition, [$q1->id => $this->correctOption($q1)]);
        $this->travel(1)->minutes();
        $this->submitWith($early, $competition, [$q1->id => $this->correctOption($q1), $q2->id => $this->correctOption($q2)]);
        $this->travel(1)->minutes();
        // Late: one attempt scoring 5, submitted after Early's best.
        $this->submitWith($late, $competition, [$q1->id => $this->correctOption($q1), $q2->id => $this->correctOption($q2)]);

        $competition->forceFill(['status' => 'results_published', 'results_published_at' => now()])->save();

        $this->getJson("/api/v1/competitions/{$competition->id}/leaderboard")
            ->assertOk()
            ->assertJsonPath('meta.participants', 2)
            ->assertJsonPath('data.0.display_name', 'Early')
            ->assertJsonPath('data.0.score', '5.00')
            ->assertJsonPath('data.1.display_name', 'Late');
    }

    public function test_shuffling_is_stable_per_attempt_and_keeps_option_identity(): void
    {
        [$competition] = $this->openCompetition(['shuffle_questions' => true, 'shuffle_options' => true]);
        $user = $this->profile();

        $first = $this->start($user, $competition)->json('data');
        $again = $this->actingAsProfile($user)->getJson("/api/v1/attempts/{$first['id']}")->json('data');

        $this->assertSame(array_column($first['questions'], 'id'), array_column($again['questions'], 'id'));
        $this->assertSame(
            array_column($first['questions'][0]['options'], 'id'),
            array_column($again['questions'][0]['options'], 'id'),
        );
    }

    public function test_participation_is_rate_limited_per_user(): void
    {
        config(['app.competition_rate_limit_per_minute' => 2]);
        [$competition] = $this->openCompetition();
        $user = $this->profile();

        $this->start($user, $competition)->assertCreated();
        $this->start($user, $competition)->assertOk();
        $this->start($user, $competition)->assertTooManyRequests();
        $this->start($this->profile(), $competition)->assertCreated();
    }

    /**
     * An open competition with a 2-point and a 3-point question.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{0: Competition, 1: CompetitionQuestion, 2: CompetitionQuestion}
     */
    private function openCompetition(array $attributes = []): array
    {
        $competition = $this->competition($this->mosque('Mosque'), 'scheduled', $attributes);

        return [$competition, $this->question($competition, 1, 2), $this->question($competition, 0, 3)];
    }

    private function start(UserProfile $user, Competition $competition): TestResponse
    {
        return $this->actingAsProfile($user)->postJson("/api/v1/competitions/{$competition->id}/attempts");
    }

    /**
     * @param  array<string, string>  $answers  question id => option id
     */
    private function submitWith(UserProfile $user, Competition $competition, array $answers): void
    {
        $attempt = $this->start($user, $competition)->assertCreated()->json('data.id');
        $this->actingAsProfile($user)->postJson("/api/v1/attempts/{$attempt}/submit", ['answers' => array_map(
            static fn (string $question, string $option): array => ['question_id' => $question, 'selected_option_id' => $option],
            array_keys($answers),
            $answers,
        )])->assertOk();
    }

    private function insertAttempt(Competition $competition, UserProfile $user, int $number, string $status): void
    {
        $attempt = new CompetitionAttempt;
        $attempt->competition_id = $competition->id;
        $attempt->user_profile_id = $user->id;
        $attempt->attempt_number = $number;
        $attempt->status = $status;
        $attempt->started_at = now();
        // Own savepoint, so the expected violation does not abort the test transaction on PostgreSQL.
        DB::transaction(fn () => $attempt->save());
    }

    private function assertNoLeak(TestResponse $response): void
    {
        foreach (self::LEAK_MARKERS as $marker) {
            $this->assertStringNotContainsString($marker, (string) $response->getContent(), "Response leaked {$marker}.");
        }
    }
}
