<?php

namespace App\Modules\AccessControl\Application;

use App\Models\Mosque;
use App\Models\MosqueMembership;
use App\Models\Role;
use App\Models\UserProfile;
use App\Modules\AccessControl\Domain\MembershipStatus;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

/**
 * Grants an existing (already authenticated, therefore verified) user profile a
 * mosque-scoped role. Access is never granted from a typed email address.
 */
class AssignMosqueMember
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(UserProfile $actor, Mosque $mosque, string $userProfileId, string $roleCode): MosqueMembership
    {
        return DB::transaction(function () use ($actor, $mosque, $userProfileId, $roleCode): MosqueMembership {
            $role = Role::query()->where('code', $roleCode)->where('scope', 'mosque')->firstOrFail();

            $exists = MosqueMembership::query()
                ->where('mosque_id', $mosque->getKey())
                ->where('user_profile_id', $userProfileId)
                ->where('role_id', $role->getKey())
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw new DomainRuleViolation(
                    'MEMBERSHIP_EXISTS',
                    'This user already has this role in the mosque. Update the existing membership instead.',
                );
            }

            $membership = new MosqueMembership;
            $membership->mosque_id = $mosque->getKey();
            $membership->user_profile_id = $userProfileId;
            $membership->role_id = $role->getKey();
            $membership->status = MembershipStatus::Active->value;
            $membership->created_by = $actor->getKey();
            $membership->save();

            $this->audit->record($actor, 'membership.created', 'mosque_membership', $membership->getKey(), $mosque->getKey(), [
                'user_profile_id' => $userProfileId,
                'role' => $role->code,
            ]);

            return $membership->load(['role', 'userProfile']);
        });
    }
}
