<?php

namespace App\Modules\Competitions\Presentation\Http\Requests;

use App\Models\CompetitionAttempt;
use App\Modules\Competitions\Application\QuestionAdministration;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Answers for an attempt: selected option ids only. Correctness, points and
 * scores are never accepted from the client. Attempts of other users are
 * reported as not found.
 */
class AnswersRequest extends FormRequest
{
    public function authorize(): Response
    {
        return $this->attempt()->user_profile_id === $this->user()?->getKey()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'answers' => [$this->isMethod('PUT') ? 'present' : 'sometimes', 'array', 'max:'.QuestionAdministration::MAX_QUESTIONS],
            'answers.*' => ['array:question_id,selected_option_id'],
            'answers.*.question_id' => ['required', 'uuid', 'distinct'],
            'answers.*.selected_option_id' => ['present', 'nullable', 'uuid'],
        ];
    }

    /** @return list<array{question_id: string, selected_option_id: ?string}> */
    public function answers(): array
    {
        return array_values($this->validated('answers', []));
    }

    public function attempt(): CompetitionAttempt
    {
        /** @var CompetitionAttempt $attempt */
        $attempt = $this->route('attempt');

        return $attempt;
    }
}
