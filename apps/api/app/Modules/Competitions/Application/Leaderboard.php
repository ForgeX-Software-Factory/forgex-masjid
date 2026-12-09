<?php

namespace App\Modules\Competitions\Application;

use App\Models\Competition;
use App\Models\UserProfile;
use App\Modules\Competitions\Domain\AttemptStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Ranking: each participant's best submitted attempt, ordered by score
 * descending, then submission time ascending (earlier wins), then attempt id
 * for a stable order. This rule is part of the published product rules.
 */
class Leaderboard
{
    /**
     * @return list<array{rank: int, user_profile_id: string, display_name: ?string, score: string, max_score: string, submitted_at: string}>
     */
    public function top(Competition $competition, int $limit, int $offset = 0): array
    {
        $rows = $this->ranked($competition)->offset($offset)->limit($limit)->get();

        return $rows->values()->map(fn (object $row, int $index): array => [
            'rank' => $offset + $index + 1,
            'user_profile_id' => $row->user_profile_id,
            'display_name' => $row->display_name,
            'score' => number_format((float) $row->score, 2, '.', ''),
            'max_score' => number_format((float) $row->max_score, 2, '.', ''),
            'submitted_at' => CarbonImmutable::parse($row->submitted_at)->utc()->toIso8601String(),
        ])->all();
    }

    public function participantCount(Competition $competition): int
    {
        return DB::query()->fromSub($this->best($competition), 'best')->where('rn', 1)->count();
    }

    /**
     * The caller's best attempt and rank, or null when they have no submitted attempt.
     *
     * @return array{rank: int, attempt_id: string, score: string, max_score: string}|null
     */
    public function positionOf(Competition $competition, UserProfile $user): ?array
    {
        $mine = DB::query()->fromSub($this->best($competition), 'best')
            ->where('rn', 1)
            ->where('user_profile_id', $user->getKey())
            ->first();

        if ($mine === null) {
            return null;
        }

        $ahead = DB::query()->fromSub($this->best($competition), 'best')
            ->where('rn', 1)
            ->where(function (Builder $query) use ($mine): void {
                $query->where('score', '>', $mine->score)
                    ->orWhere(fn (Builder $tie) => $tie->where('score', $mine->score)->where('submitted_at', '<', $mine->submitted_at))
                    ->orWhere(fn (Builder $tie) => $tie->where('score', $mine->score)
                        ->where('submitted_at', $mine->submitted_at)
                        ->where('id', '<', $mine->id));
            })
            ->count();

        return [
            'rank' => $ahead + 1,
            'attempt_id' => $mine->id,
            'score' => number_format((float) $mine->score, 2, '.', ''),
            'max_score' => number_format((float) $mine->max_score, 2, '.', ''),
        ];
    }

    private function ranked(Competition $competition): Builder
    {
        return DB::query()->fromSub($this->best($competition), 'best')
            ->join('user_profiles', 'user_profiles.id', '=', 'best.user_profile_id')
            ->where('best.rn', 1)
            ->orderByDesc('best.score')
            ->orderBy('best.submitted_at')
            ->orderBy('best.id')
            ->select(['best.*', 'user_profiles.display_name']);
    }

    /** Submitted attempts numbered per participant, best first. */
    private function best(Competition $competition): Builder
    {
        return DB::table('competition_attempts')
            ->where('competition_id', $competition->getKey())
            ->where('status', AttemptStatus::Submitted->value)
            ->select(['id', 'user_profile_id', 'score', 'max_score', 'submitted_at'])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY user_profile_id ORDER BY score DESC, submitted_at ASC, id ASC) AS rn');
    }
}
