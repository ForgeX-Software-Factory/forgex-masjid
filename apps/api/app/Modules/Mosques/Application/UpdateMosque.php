<?php

namespace App\Modules\Mosques\Application;

use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Mosques\Domain\MosqueStatus;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

class UpdateMosque
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Authorization (including the platform-only status change) is enforced
     * by the caller; this use case enforces lifecycle rules.
     *
     * @param  array<string, mixed>  $changes  Validated profile attributes.
     */
    public function handle(UserProfile $actor, Mosque $mosque, array $changes): Mosque
    {
        return DB::transaction(function () use ($actor, $mosque, $changes): Mosque {
            $mosque = Mosque::query()->lockForUpdate()->findOrFail($mosque->getKey());
            $current = $mosque->statusEnum();

            if ($current === MosqueStatus::Archived) {
                throw new DomainRuleViolation('MOSQUE_ARCHIVED', 'Archived mosques are read-only.');
            }

            if (! $actor->isPlatformAdmin() && ! $current->isEditableByStaff()) {
                throw new DomainRuleViolation(
                    'MOSQUE_NOT_EDITABLE',
                    'This mosque cannot be edited while it is '.$current->value.'.',
                );
            }

            if (array_key_exists('status', $changes)) {
                $target = MosqueStatus::from($changes['status']);

                if (! $current->canTransitionTo($target)) {
                    throw new DomainRuleViolation(
                        'INVALID_STATUS_TRANSITION',
                        "A mosque cannot move from {$current->value} to {$target->value}.",
                    );
                }
            }

            $mosque->fill($changes);
            $changedFields = array_keys($mosque->getDirty());

            if ($changedFields === []) {
                return $mosque;
            }

            $mosque->save();

            $this->audit->record($actor, 'mosque.updated', 'mosque', $mosque->getKey(), $mosque->getKey(), [
                'fields' => $changedFields,
            ]);

            if (in_array('status', $changedFields, true)) {
                $this->audit->record($actor, 'mosque.status_changed', 'mosque', $mosque->getKey(), $mosque->getKey(), [
                    'from' => $current->value,
                    'to' => $mosque->status,
                ]);
            }

            return $mosque;
        });
    }
}
