<?php

namespace App\Modules\Competitions\Presentation\Http\Controllers;

use App\Models\Competition;
use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\Competitions\Application\CompetitionAdministration;
use App\Modules\Competitions\Application\CompetitionLifecycle;
use App\Modules\Competitions\Application\Leaderboard;
use App\Modules\Competitions\Domain\AttemptStatus;
use App\Modules\Competitions\Presentation\Http\Requests\CompetitionRequest;
use App\Modules\Competitions\Presentation\Http\Resources\AdminCompetitionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AdminCompetitionController
{
    private const PER_PAGE = 50;

    private const RESULTS_PER_PAGE = 100;

    public function index(Request $request, Mosque $mosque): AnonymousResourceCollection
    {
        Gate::forUser($request->user())->authorize('manageCompetitions', $mosque);

        return AdminCompetitionResource::collection(
            $mosque->competitions()->withCount(['questions', 'attempts'])
                ->orderByDesc('starts_at')->orderBy('id')
                ->paginate(self::PER_PAGE),
        );
    }

    public function store(CompetitionRequest $request, Mosque $mosque, CompetitionAdministration $administration): JsonResponse
    {
        $competition = $administration->create($this->user($request), $mosque, $request->competitionData());

        return $this->resource($competition)->response()->setStatusCode(201);
    }

    public function show(Request $request, Competition $competition): AdminCompetitionResource
    {
        $this->authorize($request, $competition);

        return $this->resource($competition);
    }

    public function update(
        CompetitionRequest $request,
        Competition $competition,
        CompetitionAdministration $administration,
    ): AdminCompetitionResource {
        return $this->resource($administration->update($this->user($request), $competition, $request->competitionData()));
    }

    public function publish(Request $request, Competition $competition, CompetitionLifecycle $lifecycle): AdminCompetitionResource
    {
        $this->authorize($request, $competition);

        return $this->resource($lifecycle->publish($this->user($request), $competition));
    }

    public function unpublish(Request $request, Competition $competition, CompetitionLifecycle $lifecycle): AdminCompetitionResource
    {
        $this->authorize($request, $competition);

        return $this->resource($lifecycle->unpublish($this->user($request), $competition));
    }

    public function close(Request $request, Competition $competition, CompetitionLifecycle $lifecycle): AdminCompetitionResource
    {
        $this->authorize($request, $competition);

        return $this->resource($lifecycle->close($this->user($request), $competition));
    }

    public function publishResults(Request $request, Competition $competition, CompetitionLifecycle $lifecycle): AdminCompetitionResource
    {
        $this->authorize($request, $competition);

        return $this->resource($lifecycle->publishResults($this->user($request), $competition));
    }

    public function archive(Request $request, Competition $competition, CompetitionLifecycle $lifecycle): AdminCompetitionResource
    {
        $this->authorize($request, $competition);

        return $this->resource($lifecycle->archive($this->user($request), $competition));
    }

    /** Ranked results for staff, available at any time (including before reveal). */
    public function results(Request $request, Competition $competition, Leaderboard $leaderboard): JsonResponse
    {
        $this->authorize($request, $competition);

        $page = max(1, (int) $request->query('page', '1'));
        $total = $leaderboard->participantCount($competition);

        return response()->json([
            'data' => $leaderboard->top($competition, self::RESULTS_PER_PAGE, ($page - 1) * self::RESULTS_PER_PAGE),
            'meta' => [
                'current_page' => $page,
                'last_page' => max(1, (int) ceil($total / self::RESULTS_PER_PAGE)),
                'per_page' => self::RESULTS_PER_PAGE,
                'total' => $total,
                'in_progress' => $competition->attempts()->where('status', AttemptStatus::InProgress->value)->count(),
                'submitted' => $competition->attempts()->where('status', AttemptStatus::Submitted->value)->count(),
            ],
        ]);
    }

    private function authorize(Request $request, Competition $competition): void
    {
        Gate::forUser($request->user())->authorize('manageCompetitions', $competition->mosque);
    }

    private function resource(Competition $competition): AdminCompetitionResource
    {
        return new AdminCompetitionResource(
            $competition->fresh(['questions.options'])->loadCount(['questions', 'attempts']),
        );
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
