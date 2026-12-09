<?php

namespace App\Modules\Ramadan\Presentation\Http\Controllers;

use App\Models\Mosque;
use App\Modules\Ramadan\Application\PublicKhatmahQueries;
use App\Modules\Ramadan\Presentation\Http\Resources\ScheduleItemResource;
use App\Modules\Ramadan\Presentation\Http\Resources\SeasonResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicRamadanController
{
    public function __construct(private readonly PublicKhatmahQueries $queries) {}

    public function seasons(string $slug): AnonymousResourceCollection
    {
        return SeasonResource::collection($this->queries->seasons($this->mosque($slug)));
    }

    public function khatmah(Request $request, string $slug, string $seasonId): JsonResponse
    {
        ['season' => $season, 'plan' => $plan] = $this->queries->publishedKhatmah($this->mosque($slug), $seasonId);

        return response()->json(['data' => [
            'season' => (new SeasonResource($season))->toArray($request),
            'plan' => [
                'id' => $plan->id,
                'name' => $plan->name,
                'description' => $plan->description,
                'published_at' => $plan->published_at?->toIso8601String(),
            ],
            'items' => ScheduleItemResource::collection($plan->items)->toArray($request),
        ]]);
    }

    private function mosque(string $slug): Mosque
    {
        return Mosque::query()->publiclyVisible()->where('slug', $slug)->firstOrFail();
    }
}
