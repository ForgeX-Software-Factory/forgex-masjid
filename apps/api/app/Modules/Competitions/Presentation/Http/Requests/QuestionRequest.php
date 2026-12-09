<?php

namespace App\Modules\Competitions\Presentation\Http\Requests;

use App\Models\Competition;
use App\Models\CompetitionQuestion;
use App\Modules\Competitions\Domain\QuestionType;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create (competition route) or update (question route) a question. Options
 * are always sent as a complete list with exactly one correct option; on
 * update they are required whenever the question type changes.
 */
class QuestionRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('manageCompetitions', $this->competition()->mosque);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $updating = $this->question() !== null;
        $presence = $updating ? ['sometimes', 'required'] : ['required'];

        return [
            'question_text' => [...$presence, 'string', 'max:1000'],
            'question_type' => [...$presence, Rule::in(QuestionType::values())],
            'points' => ['sometimes', 'numeric', 'decimal:0,2', 'between:0,1000'],
            'explanation' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'options' => [
                ...($updating ? ['sometimes', 'required_with:question_type'] : ['required']),
                'array',
                'min:2',
                'max:'.QuestionType::MAX_OPTIONS,
            ],
            'options.*' => ['array'],
            'options.*.option_text' => ['required', 'string', 'max:300'],
            'options.*.is_correct' => ['required', 'boolean'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->has('options')) {
                return;
            }

            $options = array_values((array) $this->input('options'));
            $correct = count(array_filter($options, fn ($option): bool => filter_var($option['is_correct'] ?? false, FILTER_VALIDATE_BOOL)));
            if ($correct !== 1) {
                $validator->errors()->add('options', 'Mark exactly one option as correct.');
            }

            $type = QuestionType::from($this->input('question_type', $this->question()?->question_type));
            if (count($options) > $type->maxOptions()) {
                $validator->errors()->add('options', 'A true/false question has exactly two options.');
            }
        }];
    }

    public function competition(): Competition
    {
        /** @var Competition $competition */
        $competition = $this->question()?->competition ?? $this->route('competition');

        return $competition;
    }

    public function question(): ?CompetitionQuestion
    {
        $question = $this->route('question');

        return $question instanceof CompetitionQuestion ? $question : null;
    }
}
