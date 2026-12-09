<?php

namespace App\Modules\Ramadan\Presentation\Http\Resources;

use App\Models\KhatmahPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KhatmahPlan
 */
class AdminKhatmahPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'season_id' => $this->season_id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'season' => $this->whenLoaded('season', fn () => new SeasonResource($this->season)),
            'items' => ScheduleItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
