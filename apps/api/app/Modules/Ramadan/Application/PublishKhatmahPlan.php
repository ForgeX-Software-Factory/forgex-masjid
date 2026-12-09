<?php

namespace App\Modules\Ramadan\Application;

use App\Models\KhatmahPlan;
use App\Models\RamadanSeason;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Ramadan\Domain\PlanStatus;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

class PublishKhatmahPlan
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function publish(UserProfile $actor, KhatmahPlan $plan): KhatmahPlan
    {
        return DB::transaction(function () use ($actor, $plan): KhatmahPlan {
            // Lock the season so two plans cannot be published concurrently.
            $season = RamadanSeason::query()->lockForUpdate()->findOrFail($plan->season_id);
            $plan = KhatmahPlan::query()->lockForUpdate()->findOrFail($plan->getKey());
            RamadanGuards::assertNotArchived($season);

            if ($plan->statusEnum() === PlanStatus::Published) {
                return $plan;
            }

            if (! $plan->items()->exists()) {
                throw new DomainRuleViolation('KHATMAH_PLAN_EMPTY', 'Add schedule items before publishing the plan.');
            }

            $otherPublished = KhatmahPlan::query()
                ->where('season_id', $season->getKey())
                ->where('status', PlanStatus::Published->value)
                ->whereKeyNot($plan->getKey())
                ->exists();

            if ($otherPublished) {
                throw new DomainRuleViolation(
                    'KHATMAH_PLAN_ALREADY_PUBLISHED',
                    'Another plan is already published for this season. Unpublish it first.',
                );
            }

            $plan->status = PlanStatus::Published->value;
            $plan->published_at = now();
            $plan->save();

            $this->audit->record($actor, 'khatmah_plan.published', 'khatmah_plan', $plan->getKey(), $season->mosque_id);

            return $plan;
        });
    }

    public function unpublish(UserProfile $actor, KhatmahPlan $plan): KhatmahPlan
    {
        return DB::transaction(function () use ($actor, $plan): KhatmahPlan {
            $plan = KhatmahPlan::query()->with('season')->lockForUpdate()->findOrFail($plan->getKey());
            RamadanGuards::assertNotArchived($plan->season);

            if ($plan->statusEnum() !== PlanStatus::Published) {
                return $plan;
            }

            $plan->status = PlanStatus::Draft->value;
            $plan->published_at = null;
            $plan->save();

            $this->audit->record($actor, 'khatmah_plan.unpublished', 'khatmah_plan', $plan->getKey(), $plan->season->mosque_id);

            return $plan;
        });
    }
}
