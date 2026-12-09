<?php

namespace App\Modules\AccessControl\Application;

use App\Models\Mosque;
use App\Models\Permission;
use App\Models\UserProfile;
use App\Modules\AccessControl\Domain\MembershipStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class MosquePermissionChecker
{
    public function allows(UserProfile $user, Mosque $mosque, string $permissionCode): bool
    {
        return $this->activePermissionQuery($user)
            ->where('mosque_memberships.mosque_id', $mosque->getKey())
            ->where('permissions.code', $permissionCode)
            ->exists();
    }

    public function hasActiveMembership(UserProfile $user, Mosque $mosque): bool
    {
        return DB::table('mosque_memberships')
            ->where('user_profile_id', $user->getKey())
            ->where('mosque_id', $mosque->getKey())
            ->where('status', MembershipStatus::Active->value)
            ->exists();
    }

    /**
     * Permission codes the user holds, keyed by mosque id. Platform administrators
     * receive every mosque permission for every requested mosque.
     *
     * @param  list<string>  $mosqueIds
     * @return array<string, list<string>>
     */
    public function permissionsByMosque(UserProfile $user, array $mosqueIds): array
    {
        if ($mosqueIds === []) {
            return [];
        }

        if ($user->isPlatformAdmin()) {
            $all = Permission::query()->orderBy('code')->pluck('code')->all();

            return array_fill_keys($mosqueIds, $all);
        }

        $result = array_fill_keys($mosqueIds, []);
        $rows = $this->activePermissionQuery($user)
            ->whereIn('mosque_memberships.mosque_id', $mosqueIds)
            ->select(['mosque_memberships.mosque_id', 'permissions.code'])
            ->distinct()
            ->orderBy('permissions.code')
            ->get();

        foreach ($rows as $row) {
            $result[$row->mosque_id][] = $row->code;
        }

        return $result;
    }

    private function activePermissionQuery(UserProfile $user): Builder
    {
        return DB::table('mosque_memberships')
            ->join('roles', 'roles.id', '=', 'mosque_memberships.role_id')
            ->join('role_permissions', 'role_permissions.role_id', '=', 'roles.id')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('mosque_memberships.user_profile_id', $user->getKey())
            ->where('mosque_memberships.status', MembershipStatus::Active->value)
            ->where('roles.scope', 'mosque');
    }
}
