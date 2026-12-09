<?php

namespace App\Modules\AccessControl\Application;

use App\Models\MosqueMembership;
use App\Models\Role;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

class UpdateMosqueMembership
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{status?: string, role_code?: string}  $changes
     */
    public function handle(UserProfile $actor, MosqueMembership $membership, array $changes): MosqueMembership
    {
        if ($membership->user_profile_id === $actor->getKey()) {
            throw new DomainRuleViolation(
                'CANNOT_MODIFY_OWN_MEMBERSHIP',
                'You cannot change your own membership. Ask another administrator.',
            );
        }

        return DB::transaction(function () use ($actor, $membership, $changes): MosqueMembership {
            $membership = MosqueMembership::query()->lockForUpdate()->findOrFail($membership->getKey());
            $before = ['status' => $membership->status, 'role_id' => $membership->role_id];

            if (isset($changes['role_code'])) {
                $role = Role::query()->where('code', $changes['role_code'])->where('scope', 'mosque')->firstOrFail();

                $duplicate = MosqueMembership::query()
                    ->where('mosque_id', $membership->mosque_id)
                    ->where('user_profile_id', $membership->user_profile_id)
                    ->where('role_id', $role->getKey())
                    ->whereKeyNot($membership->getKey())
                    ->exists();

                if ($duplicate) {
                    throw new DomainRuleViolation('MEMBERSHIP_EXISTS', 'This user already has this role in the mosque.');
                }

                $membership->role_id = $role->getKey();
            }

            if (isset($changes['status'])) {
                $membership->status = $changes['status'];
            }

            if (! $membership->isDirty()) {
                return $membership->load(['role', 'userProfile']);
            }

            $membership->save();
            $membership->load(['role', 'userProfile']);

            $this->audit->record($actor, 'membership.updated', 'mosque_membership', $membership->getKey(), $membership->mosque_id, [
                'user_profile_id' => $membership->user_profile_id,
                'status' => ['from' => $before['status'], 'to' => $membership->status],
                'role_changed' => $before['role_id'] !== $membership->role_id,
                'role' => $membership->role->code,
            ]);

            return $membership;
        });
    }
}
