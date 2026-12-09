<?php

namespace App\Modules\Ramadan\Presentation\Http\Resources;

use Illuminate\Http\Request;

class AdminSeasonResource extends SeasonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'mosque_id' => $this->mosque_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'plans' => AdminKhatmahPlanResource::collection($this->whenLoaded('plans')),
        ];
    }
}
