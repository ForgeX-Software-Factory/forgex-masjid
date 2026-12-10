<?php

namespace App\Modules\Ramadan\Presentation\Http\Controllers;

use App\Models\KhatmahPlan;
use App\Models\RamadanSeason;
use App\Models\UserProfile;
use App\Modules\Quran\Domain\AyahRange;
use App\Modules\Quran\Domain\QuranStructure;
use App\Modules\Quran\Presentation\Http\Resources\AyahRangeResource;
use App\Modules\Ramadan\Application\CreateKhatmahPlan;
use App\Modules\Ramadan\Application\ProposeAyahSchedule;
use App\Modules\Ramadan\Application\PublishKhatmahPlan;
use App\Modules\Ramadan\Application\ReplaceKhatmahSchedule;
use App\Modules\Ramadan\Application\UpdateKhatmahPlan;
use App\Modules\Ramadan\Presentation\Http\Requests\AyahDistributionRequest;
use App\Modules\Ramadan\Presentation\Http\Requests\KhatmahPlanRequest;
use App\Modules\Ramadan\Presentation\Http\Requests\ReplaceScheduleRequest;
use App\Modules\Ramadan\Presentation\Http\Resources\AdminKhatmahPlanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminKhatmahPlanController
{
    public function show(Request $request, KhatmahPlan $plan): AdminKhatmahPlanResource
    {
        $this->authorize($request, $plan);

        return $this->resource($plan);
    }

    public function store(KhatmahPlanRequest $request, RamadanSeason $season, CreateKhatmahPlan $createPlan): JsonResponse
    {
        $plan = $createPlan->handle($this->user($request), $season, $request->validated());

        return $this->resource($plan)->response()->setStatusCode(201);
    }

    public function update(KhatmahPlanRequest $request, KhatmahPlan $plan, UpdateKhatmahPlan $updatePlan): AdminKhatmahPlanResource
    {
        return $this->resource($updatePlan->handle($this->user($request), $plan, $request->validated()));
    }

    public function replaceSchedule(
        ReplaceScheduleRequest $request,
        KhatmahPlan $plan,
        ReplaceKhatmahSchedule $replaceSchedule,
    ): AdminKhatmahPlanResource {
        return $this->resource($replaceSchedule->handle($this->user($request), $plan, $request->items()));
    }

    /** Proposes balanced ayah-range rows for review; nothing is saved. */
    public function proposeDistribution(AyahDistributionRequest $request, KhatmahPlan $plan, ProposeAyahSchedule $proposer, QuranStructure $quran): JsonResponse
    {
        $rows = $proposer->propose($request->firstDay(), (int) $request->input('days'), array_values($request->input('sessions')), $request->unit());

        return response()->json(['data' => array_map(static fn (array $row): array => $row + [
            'ayah_range' => AyahRangeResource::make(new AyahRange(
                $quran->globalPosition($row['ayah_start']['surah'], $row['ayah_start']['ayah']),
                $quran->globalPosition($row['ayah_end']['surah'], $row['ayah_end']['ayah']),
            )),
        ], $rows)]);
    }

    public function publish(Request $request, KhatmahPlan $plan, PublishKhatmahPlan $publisher): AdminKhatmahPlanResource
    {
        $this->authorize($request, $plan);

        return $this->resource($publisher->publish($this->user($request), $plan));
    }

    public function unpublish(Request $request, KhatmahPlan $plan, PublishKhatmahPlan $publisher): AdminKhatmahPlanResource
    {
        $this->authorize($request, $plan);

        return $this->resource($publisher->unpublish($this->user($request), $plan));
    }

    private function authorize(Request $request, KhatmahPlan $plan): void
    {
        Gate::forUser($request->user())->authorize('manageKhatmah', $plan->season->mosque);
    }

    private function resource(KhatmahPlan $plan): AdminKhatmahPlanResource
    {
        return new AdminKhatmahPlanResource($plan->fresh(['season', 'items']));
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
