<?php

namespace App\Modules\Mosques\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class FollowedMosqueResource extends PublicMosqueResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $followedAt = $this->pivot?->created_at;

        return [
            ...parent::toArray($request),
            'followed_at' => $followedAt === null ? null : Carbon::parse($followedAt)->toIso8601String(),
        ];
    }
}
