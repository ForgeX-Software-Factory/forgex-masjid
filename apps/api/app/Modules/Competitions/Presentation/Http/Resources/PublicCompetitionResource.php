<?php

namespace App\Modules\Competitions\Presentation\Http\Resources;

use App\Models\Competition;
use App\Models\CompetitionQuestion;
use App\Models\QuestionOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public competition definition. Never contains questions, options or the
 * answer key before answers are revealed; questions are delivered to
 * participants only inside their own attempt.
 *
 * @mixin Competition
 */
class PublicCompetitionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $revealed = $this->answersRevealed();

        return [
            'id' => $this->id,
            'mosque' => $this->whenLoaded('mosque', fn (): array => ['slug' => $this->mosque->slug, 'name' => $this->mosque->name]),
            'season_id' => $this->season_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->effectiveStatus()->value,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'results_reveal_at' => $this->results_reveal_at?->toIso8601String(),
            'max_attempts' => $this->max_attempts,
            'question_count' => $this->whenCounted('questions'),
            'results_available' => $revealed,
            // Answer review, only after reveal.
            'questions' => $this->when($revealed && $this->relationLoaded('questions'), fn () => $this->questions
                ->map(fn (CompetitionQuestion $question): array => [
                    'id' => $question->id,
                    'question_text' => $question->question_text,
                    'question_type' => $question->question_type,
                    'points' => $question->points,
                    'options' => $question->options->map(fn (QuestionOption $option): array => [
                        'id' => $option->id,
                        'option_text' => $option->option_text,
                    ])->all(),
                    'correct_option_id' => $question->correctOptionId(),
                    'explanation' => $question->explanation,
                ])->all()),
            'server_time' => now()->toIso8601String(),
        ];
    }
}
