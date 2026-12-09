<?php

namespace App\Modules\Competitions\Presentation\Http\Requests;

use App\Models\Competition;
use App\Modules\Competitions\Application\QuestionAdministration;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReorderQuestionsRequest extends FormRequest
{
    public function authorize(): Response
    {
        /** @var Competition $competition */
        $competition = $this->route('competition');

        return Gate::forUser($this->user())->inspect('manageCompetitions', $competition->mosque);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'question_ids' => ['required', 'array', 'max:'.QuestionAdministration::MAX_QUESTIONS],
            'question_ids.*' => ['required', 'uuid', 'distinct'],
        ];
    }
}
