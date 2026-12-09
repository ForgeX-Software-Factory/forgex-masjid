<?php

namespace App\Modules\Mosques\Application;

use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\AccessControl\Domain\MembershipStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Mosques the user may administer: every mosque for platform administrators,
 * otherwise mosques where the user holds an active membership.
 */
class ListManagedMosques
{
    public function handle(UserProfile $user, ?string $search, ?string $status, int $perPage): LengthAwarePaginator
    {
        return Mosque::query()
            ->unless($user->isPlatformAdmin(), fn (Builder $query) => $query->whereHas(
                'memberships',
                fn (Builder $membership) => $membership
                    ->where('user_profile_id', $user->getKey())
                    ->where('status', MembershipStatus::Active->value),
            ))
            ->when($search, fn (Builder $query, string $term) => $query->whereLike('name', '%'.SearchTerm::escape($term).'%'))
            ->when($status, fn (Builder $query, string $value) => $query->where('status', $value))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
