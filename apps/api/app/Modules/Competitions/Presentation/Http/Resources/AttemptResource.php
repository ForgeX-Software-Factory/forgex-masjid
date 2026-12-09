<?php

namespace App\Modules\Competitions\Presentation\Http\Resources;

use App\Models\CompetitionAnswer;
use App\Models\CompetitionAttempt;
use App\Models\CompetitionQuestion;
use App\Models\QuestionOption;
use App\Modules\Competitions\Domain\Shuffle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A participant's own attempt with the questions to answer. Correctness,
 * explanations and scores appear only once the competition's answers are
 * revealed, so neither the payload nor score differences between attempts
 * leak the answer key early.
 *
 * @mixin CompetitionAttempt
 */
class AttemptResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $competition = $this->competition;
        $revealed = $competition->answersRevealed();
        $answers = $this->answers->keyBy('question_id');

        $questions = $competition->questions->all();
        if ($competition->shuffle_questions) {
            $questions = Shuffle::order($questions, $this->id, fn (CompetitionQuestion $question): string => $question->id);
        }

        return [
            'id' => $this->id,
            'competition_id' => $this->competition_id,
            'attempt_number' => $this->attempt_number,
            'status' => $this->status,
            'started_at' => $this->started_at->toIso8601String(),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'ends_at' => $competition->ends_at->toIso8601String(),
            'server_time' => now()->toIso8601String(),
            'results_available' => $revealed,
            'score' => $this->when($revealed, $this->score),
            'max_score' => $this->when($revealed, $this->max_score),
            'questions' => array_map(function (CompetitionQuestion $question) use ($competition, $revealed, $answers): array {
                $options = $question->options->all();
                if ($competition->shuffle_options) {
                    $options = Shuffle::order($options, $this->id.'|'.$question->id, fn (QuestionOption $option): string => $option->id);
                }
                /** @var CompetitionAnswer|null $answer */
                $answer = $answers->get($question->id);

                return [
                    'id' => $question->id,
                    'question_text' => $question->question_text,
                    'question_type' => $question->question_type,
                    'points' => $question->points,
                    'options' => array_map(fn (QuestionOption $option): array => [
                        'id' => $option->id,
                        'option_text' => $option->option_text,
                    ], $options),
                    'selected_option_id' => $answer?->selected_option_id,
                    ...($revealed ? [
                        'correct_option_id' => $question->correctOptionId(),
                        'is_correct' => $answer?->is_correct ?? false,
                        'explanation' => $question->explanation,
                    ] : []),
                ];
            }, array_values($questions)),
        ];
    }
}
