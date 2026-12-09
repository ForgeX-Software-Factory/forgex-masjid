<?php

namespace App\Modules\Follows\Application;

use App\Models\UserProfile;
use App\Modules\Mosques\Domain\MosqueStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListFollowedMosques
{
    /** Only publicly visible mosques are listed; follows of suspended mosques are kept but hidden. */
    public function handle(UserProfile $user, int $perPage): LengthAwarePaginator
    {
        return $user->followedMosques()
            ->where('mosques.status', MosqueStatus::Active->value)
            ->orderByPivot('created_at', 'desc')
            ->orderBy('mosques.id')
            ->paginate($perPage);
    }
}
