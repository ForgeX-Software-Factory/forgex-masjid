<?php

namespace App\Modules\Competitions\Presentation\Http\Resources;

use App\Models\CompetitionQuestion;
use App\Models\QuestionOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Staff view of a question with its answer key.
 *
 * @mixin CompetitionQuestion
 */
class AdminQuestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'competition_id' => $this->competition_id,
            'question_text' => $this->question_text,
            'question_type' => $this->question_type,
            'points' => $this->points,
            'display_order' => $this->display_order,
            'explanation' => $this->explanation,
            'options' => $this->options->map(fn (QuestionOption $option): array => [
                'id' => $option->id,
                'option_text' => $option->option_text,
                'display_order' => $option->display_order,
                'is_correct' => $option->is_correct,
            ])->all(),
        ];
    }
}
