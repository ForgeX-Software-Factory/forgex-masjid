<?php

namespace App\Modules\Competitions\Presentation\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionQuestion;
use App\Models\UserProfile;
use App\Modules\Competitions\Application\QuestionAdministration;
use App\Modules\Competitions\Presentation\Http\Requests\QuestionRequest;
use App\Modules\Competitions\Presentation\Http\Requests\ReorderQuestionsRequest;
use App\Modules\Competitions\Presentation\Http\Resources\AdminCompetitionResource;
use App\Modules\Competitions\Presentation\Http\Resources\AdminQuestionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AdminQuestionController
{
    public function store(QuestionRequest $request, Competition $competition, QuestionAdministration $questions): JsonResponse
    {
        $question = $questions->create($this->user($request), $competition, $request->validated());

        return (new AdminQuestionResource($question))->response()->setStatusCode(201);
    }

    public function update(QuestionRequest $request, CompetitionQuestion $question, QuestionAdministration $questions): AdminQuestionResource
    {
        return new AdminQuestionResource($questions->update($this->user($request), $question, $request->validated()));
    }

    public function destroy(Request $request, CompetitionQuestion $question, QuestionAdministration $questions): Response
    {
        Gate::forUser($request->user())->authorize('manageCompetitions', $question->competition->mosque);
        $questions->delete($this->user($request), $question);

        return response()->noContent();
    }

    public function reorder(
        ReorderQuestionsRequest $request,
        Competition $competition,
        QuestionAdministration $questions,
    ): AdminCompetitionResource {
        /** @var list<string> $ids */
        $ids = $request->validated('question_ids');
        $questions->reorder($this->user($request), $competition, $ids);

        return new AdminCompetitionResource($competition->fresh(['questions.options'])->loadCount(['questions', 'attempts']));
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
