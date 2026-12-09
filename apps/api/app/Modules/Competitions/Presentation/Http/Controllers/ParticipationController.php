<?php

namespace App\Modules\Competitions\Presentation\Http\Controllers;

use App\Models\CompetitionAttempt;
use App\Models\UserProfile;
use App\Modules\Competitions\Application\Leaderboard;
use App\Modules\Competitions\Application\Participation;
use App\Modules\Competitions\Presentation\Http\Requests\AnswersRequest;
use App\Modules\Competitions\Presentation\Http\Resources\AttemptResource;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Signed-in participants. Attempts are reachable only by their owner (others
 * get 404). Every action is rate-limited per user.
 */
class ParticipationController
{
    public function start(Request $request, string $competition, Participation $participation): JsonResponse
    {
        $this->throttle($request);
        $result = $participation->start($this->user($request), PublicCompetitionController::visible($competition));

        return $this->resource($result['attempt'])->response()->setStatusCode($result['created'] ? 201 : 200);
    }

    public function show(Request $request, CompetitionAttempt $attempt): AttemptResource
    {
        $this->throttle($request);
        $this->assertOwnVisible($request, $attempt);

        return $this->resource($attempt);
    }

    public function saveAnswers(AnswersRequest $request, CompetitionAttempt $attempt, Participation $participation): AttemptResource
    {
        $this->throttle($request);
        $this->assertOwnVisible($request, $attempt);

        return $this->resource($participation->saveAnswers($attempt, $request->answers()));
    }

    public function submit(AnswersRequest $request, CompetitionAttempt $attempt, Participation $participation): AttemptResource
    {
        $this->throttle($request);
        $this->assertOwnVisible($request, $attempt);

        return $this->resource($participation->submit($attempt, $request->answers()));
    }

    /** The caller's attempts; scores and rank only once answers are revealed. */
    public function myResult(Request $request, string $competition, Leaderboard $leaderboard): JsonResponse
    {
        $this->throttle($request);
        $model = PublicCompetitionController::visible($competition);
        $user = $this->user($request);
        $revealed = $model->answersRevealed();

        $attempts = $model->attempts()->where('user_profile_id', $user->getKey())->orderBy('attempt_number')->get();

        return response()->json(['data' => [
            'competition_id' => $model->getKey(),
            'results_available' => $revealed,
            'attempts_used' => $attempts->count(),
            'max_attempts' => $model->max_attempts,
            'attempts' => $attempts->map(fn (CompetitionAttempt $attempt): array => [
                'id' => $attempt->id,
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at->toIso8601String(),
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                ...($revealed ? ['score' => $attempt->score, 'max_score' => $attempt->max_score] : []),
            ])->all(),
            'best' => $revealed ? $leaderboard->positionOf($model, $user) : null,
        ]]);
    }

    private function assertOwnVisible(Request $request, CompetitionAttempt $attempt): void
    {
        abort_unless($attempt->user_profile_id === $this->user($request)->getKey(), 404);
        PublicCompetitionController::visible($attempt->competition_id);
    }

    private function resource(CompetitionAttempt $attempt): AttemptResource
    {
        return new AttemptResource($attempt->fresh(['competition.questions.options', 'answers']));
    }

    /** Per-user limit, applied after authentication (route throttling can only key by IP). */
    private function throttle(Request $request): void
    {
        $key = 'competition-participation:'.$this->user($request)->getKey();
        if (RateLimiter::tooManyAttempts($key, (int) config('app.competition_rate_limit_per_minute', 60))) {
            throw new ThrottleRequestsException('Too many requests.', null, ['Retry-After' => RateLimiter::availableIn($key)]);
        }
        RateLimiter::hit($key, 60);
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
