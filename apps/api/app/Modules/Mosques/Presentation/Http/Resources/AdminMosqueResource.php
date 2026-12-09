<?php

namespace App\Modules\Mosques\Presentation\Http\Resources;

use Illuminate\Http\Request;

class AdminMosqueResource extends PublicMosqueResource
{
    /** @var list<string>|null */
    private ?array $myPermissions = null;

    /**
     * @param  list<string>  $permissions
     */
    public function withPermissions(array $permissions): static
    {
        $this->myPermissions = $permissions;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'my_permissions' => $this->when($this->myPermissions !== null, fn () => $this->myPermissions),
        ];
    }
}
