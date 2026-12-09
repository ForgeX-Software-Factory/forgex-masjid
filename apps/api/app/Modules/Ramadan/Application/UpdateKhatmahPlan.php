<?php

namespace App\Modules\Ramadan\Application;

use App\Models\KhatmahPlan;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;

class UpdateKhatmahPlan
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Name and description only; the schedule has its own use case.
     *
     * @param  array{name?: string, description?: string|null}  $changes
     */
    public function handle(UserProfile $actor, KhatmahPlan $plan, array $changes): KhatmahPlan
    {
        RamadanGuards::assertNotArchived($plan->season);

        $plan->fill($changes);
        $changedFields = array_keys($plan->getDirty());

        if ($changedFields !== []) {
            $plan->save();
            $this->audit->record($actor, 'khatmah_plan.updated', 'khatmah_plan', $plan->getKey(), $plan->season->mosque_id, [
                'fields' => $changedFields,
            ]);
        }

        return $plan;
    }
}
