<?php

namespace App\Modules\Ramadan\Presentation\Http\Controllers;

use App\Models\Mosque;
use App\Models\RamadanSeason;
use App\Models\UserProfile;
use App\Modules\Ramadan\Application\CreateSeason;
use App\Modules\Ramadan\Application\UpdateSeason;
use App\Modules\Ramadan\Presentation\Http\Requests\StoreSeasonRequest;
use App\Modules\Ramadan\Presentation\Http\Requests\UpdateSeasonRequest;
use App\Modules\Ramadan\Presentation\Http\Resources\AdminSeasonResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AdminSeasonController
{
    private const PER_PAGE = 50;

    public function index(Request $request, Mosque $mosque): AnonymousResourceCollection
    {
        Gate::forUser($request->user())->authorize('manageKhatmah', $mosque);

        return AdminSeasonResource::collection(
            $mosque->ramadanSeasons()->orderByDesc('start_date')->orderBy('id')->paginate(self::PER_PAGE),
        );
    }

    public function show(Request $request, RamadanSeason $season): AdminSeasonResource
    {
        Gate::forUser($request->user())->authorize('manageKhatmah', $season->mosque);

        return new AdminSeasonResource($season->load(['plans' => fn ($query) => $query->orderBy('created_at')]));
    }

    public function store(StoreSeasonRequest $request, Mosque $mosque, CreateSeason $createSeason): JsonResponse
    {
        $season = $createSeason->handle($this->user($request), $mosque, $request->validated());

        return (new AdminSeasonResource($season->load('plans')))->response()->setStatusCode(201);
    }

    public function update(UpdateSeasonRequest $request, RamadanSeason $season, UpdateSeason $updateSeason): AdminSeasonResource
    {
        $updated = $updateSeason->handle(
            $this->user($request),
            $season,
            $request->seasonChanges(),
            $request->boolean('allow_overlap'),
        );

        return new AdminSeasonResource($updated->load(['plans' => fn ($query) => $query->orderBy('created_at')]));
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
