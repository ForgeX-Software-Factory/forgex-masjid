<?php

namespace App\Modules\AccessControl\Presentation\Policies;

use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\AccessControl\Application\MosquePermissionChecker;

class MosquePolicy
{
    public function __construct(private readonly MosquePermissionChecker $permissions) {}

    public function update(UserProfile $user, Mosque $mosque): bool
    {
        return $user->hasPlatformRole('platform_admin')
            || $this->permissions->allows($user, $mosque, 'mosque.update');
    }

    public function manageMembers(UserProfile $user, Mosque $mosque): bool
    {
        return $user->hasPlatformRole('platform_admin')
            || $this->permissions->allows($user, $mosque, 'members.manage');
    }

    public function manageKhatmah(UserProfile $user, Mosque $mosque): bool
    {
        return $user->hasPlatformRole('platform_admin')
            || $this->permissions->allows($user, $mosque, 'khatmah.manage');
    }

    public function manageCompetitions(UserProfile $user, Mosque $mosque): bool
    {
        return $user->hasPlatformRole('platform_admin')
            || $this->permissions->allows($user, $mosque, 'competition.manage');
    }

    public function publishAnnouncements(UserProfile $user, Mosque $mosque): bool
    {
        return $user->hasPlatformRole('platform_admin')
            || $this->permissions->allows($user, $mosque, 'announcement.publish');
    }
}
