<?php

namespace App\Modules\Competitions\Presentation\Http\Controllers;

use App\Models\Competition;
use App\Models\Mosque;
use App\Modules\Competitions\Application\Leaderboard;
use App\Modules\Competitions\Presentation\Http\Resources\PublicCompetitionResource;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicCompetitionController
{
    private const PER_PAGE = 20;

    public const LEADERBOARD_SIZE = 100;

    public function index(string $slug): AnonymousResourceCollection
    {
        $mosque = Mosque::query()->publiclyVisible()->where('slug', $slug)->firstOrFail();

        return PublicCompetitionResource::collection(
            Competition::query()->publiclyVisible()
                ->where('mosque_id', $mosque->getKey())
                ->withCount('questions')
                ->orderByDesc('starts_at')->orderBy('id')
                ->paginate(self::PER_PAGE),
        );
    }

    public function show(string $competition): PublicCompetitionResource
    {
        $model = self::visible($competition);
        if ($model->answersRevealed()) {
            $model->load('questions.options');
        }

        return new PublicCompetitionResource($model->load('mosque')->loadCount('questions'));
    }

    /** Published only after results are revealed. Shows display names, never account ids. */
    public function leaderboard(string $competition, Leaderboard $leaderboard): JsonResponse
    {
        $model = self::visible($competition);
        if (! $model->answersRevealed()) {
            throw new DomainRuleViolation('RESULTS_NOT_PUBLISHED', 'Results for this competition have not been published yet.');
        }

        $rows = array_map(static fn (array $row): array => [
            'rank' => $row['rank'],
            'display_name' => $row['display_name'],
            'score' => $row['score'],
            'max_score' => $row['max_score'],
            'submitted_at' => $row['submitted_at'],
        ], $leaderboard->top($model, self::LEADERBOARD_SIZE));

        return response()->json([
            'data' => $rows,
            'meta' => [
                'participants' => $leaderboard->participantCount($model),
                'tie_break' => 'score_desc_then_submitted_at_asc',
            ],
        ]);
    }

    /** A publicly visible competition, or 404 (drafts and private mosques are not revealed). */
    public static function visible(string $id): Competition
    {
        return Competition::query()->publiclyVisible()->whereKey($id)->firstOrFail();
    }
}
