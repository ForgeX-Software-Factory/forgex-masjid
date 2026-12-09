<?php

namespace App\Modules\AccessControl\Presentation\Policies;

use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\AccessControl\Application\MosquePermissionChecker;
use Illuminate\Auth\Access\Response;

/**
 * Mosque-scoped authorization. Callers with no active membership in a mosque
 * that is not publicly visible (pending, suspended, archived) receive "not found"
 * so its existence is not revealed; every other denial is "forbidden".
 */
class MosquePolicy
{
    public function __construct(private readonly MosquePermissionChecker $permissions) {}

    public function create(UserProfile $user): Response
    {
        return $user->isPlatformAdmin()
            ? Response::allow()
            : Response::deny('Only platform administrators can create mosques.');
    }

    public function view(UserProfile $user, Mosque $mosque): Response
    {
        return $user->isPlatformAdmin() || $this->permissions->hasActiveMembership($user, $mosque)
            ? Response::allow()
            : $this->deny($user, $mosque, 'You are not a member of this mosque.');
    }

    public function changeStatus(UserProfile $user, Mosque $mosque): Response
    {
        if ($user->isPlatformAdmin()) {
            return Response::allow();
        }

        return $this->deny($user, $mosque, 'Only platform administrators can change mosque status.');
    }

    public function update(UserProfile $user, Mosque $mosque): Response
    {
        return $this->check($user, $mosque, 'mosque.update');
    }

    public function manageMembers(UserProfile $user, Mosque $mosque): Response
    {
        return $this->check($user, $mosque, 'members.manage');
    }

    public function manageKhatmah(UserProfile $user, Mosque $mosque): Response
    {
        return $this->check($user, $mosque, 'khatmah.manage');
    }

    public function manageCompetitions(UserProfile $user, Mosque $mosque): Response
    {
        return $this->check($user, $mosque, 'competition.manage');
    }

    public function publishAnnouncements(UserProfile $user, Mosque $mosque): Response
    {
        return $this->check($user, $mosque, 'announcement.publish');
    }

    private function check(UserProfile $user, Mosque $mosque, string $permission): Response
    {
        if ($user->isPlatformAdmin() || $this->permissions->allows($user, $mosque, $permission)) {
            return Response::allow();
        }

        return $this->deny($user, $mosque, 'You do not have permission to perform this action for this mosque.');
    }

    private function deny(UserProfile $user, Mosque $mosque, string $message): Response
    {
        if ($mosque->statusEnum()->isPubliclyVisible() || $this->permissions->hasActiveMembership($user, $mosque)) {
            return Response::deny($message);
        }

        return Response::denyAsNotFound();
    }
}
