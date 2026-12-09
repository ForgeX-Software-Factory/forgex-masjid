<?php

namespace App\Modules\Competitions\Presentation\Http\Resources;

use App\Models\Competition;
use App\Models\CompetitionQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Staff view of a competition, including the answer key. Served only to
 * callers with competition.manage for the mosque.
 *
 * @mixin Competition
 */
class AdminCompetitionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mosque_id' => $this->mosque_id,
            'season_id' => $this->season_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'effective_status' => $this->effectiveStatus()->value,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'results_reveal_at' => $this->results_reveal_at?->toIso8601String(),
            'max_attempts' => $this->max_attempts,
            'shuffle_questions' => $this->shuffle_questions,
            'shuffle_options' => $this->shuffle_options,
            'published_at' => $this->published_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'results_published_at' => $this->results_published_at?->toIso8601String(),
            'answers_revealed' => $this->answersRevealed(),
            'question_count' => $this->whenCounted('questions'),
            'attempt_count' => $this->whenCounted('attempts'),
            'questions' => $this->whenLoaded('questions', fn () => $this->questions
                ->map(fn (CompetitionQuestion $question): array => AdminQuestionResource::make($question)->toArray($request))
                ->all()),
            'server_time' => now()->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
