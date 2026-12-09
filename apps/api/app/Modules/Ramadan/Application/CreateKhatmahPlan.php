<?php

namespace App\Modules\Ramadan\Application;

use App\Models\KhatmahPlan;
use App\Models\RamadanSeason;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Ramadan\Domain\PlanStatus;
use Illuminate\Support\Facades\DB;

class CreateKhatmahPlan
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{name: string, description?: string|null}  $attributes
     */
    public function handle(UserProfile $actor, RamadanSeason $season, array $attributes): KhatmahPlan
    {
        RamadanGuards::assertNotArchived($season);

        return DB::transaction(function () use ($actor, $season, $attributes): KhatmahPlan {
            $plan = new KhatmahPlan($attributes);
            $plan->season_id = $season->getKey();
            $plan->status = PlanStatus::Draft->value;
            $plan->created_by = $actor->getKey();
            $plan->save();

            $this->audit->record($actor, 'khatmah_plan.created', 'khatmah_plan', $plan->getKey(), $season->mosque_id, [
                'season_id' => $season->getKey(),
            ]);

            return $plan->refresh();
        });
    }
}
