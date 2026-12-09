<?php

namespace App\Modules\AccessControl\Application;

use App\Models\Mosque;
use App\Models\UserProfile;
use Illuminate\Support\Facades\DB;

class MosquePermissionChecker
{
    public function allows(UserProfile $user, Mosque $mosque, string $permissionCode): bool
    {
        return DB::table('mosque_memberships')
            ->join('roles', 'roles.id', '=', 'mosque_memberships.role_id')
            ->join('role_permissions', 'role_permissions.role_id', '=', 'roles.id')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('mosque_memberships.user_profile_id', $user->getKey())
            ->where('mosque_memberships.mosque_id', $mosque->getKey())
            ->where('mosque_memberships.status', 'active')
            ->where('roles.scope', 'mosque')
            ->where('permissions.code', $permissionCode)
            ->exists();
    }
}
