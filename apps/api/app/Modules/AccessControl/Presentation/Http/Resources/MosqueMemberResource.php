<?php

namespace App\Modules\AccessControl\Presentation\Http\Resources;

use App\Models\MosqueMembership;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Staff membership as seen by authorized mosque administrators. Exposes only
 * the member's display name, never contact details or auth identifiers.
 *
 * @mixin MosqueMembership
 */
class MosqueMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'role' => [
                'code' => $this->role->code,
                'name' => $this->role->name,
            ],
            'user' => [
                'id' => $this->userProfile->id,
                'display_name' => $this->userProfile->display_name,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
