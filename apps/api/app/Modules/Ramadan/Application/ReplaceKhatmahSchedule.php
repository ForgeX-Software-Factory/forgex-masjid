<?php

namespace App\Modules\Ramadan\Application;

use App\Models\KhatmahPlan;
use App\Models\KhatmahScheduleItem;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Ramadan\Domain\PlanStatus;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

/**
 * Atomically replaces a draft plan's schedule. Items are already validated
 * against the season (day range, juz range, unique day/order); this use case
 * derives each item's calendar date from its day number.
 */
class ReplaceKhatmahSchedule
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function handle(UserProfile $actor, KhatmahPlan $plan, array $items): KhatmahPlan
    {
        return DB::transaction(function () use ($actor, $plan, $items): KhatmahPlan {
            $plan = KhatmahPlan::query()->with('season')->lockForUpdate()->findOrFail($plan->getKey());
            RamadanGuards::assertNotArchived($plan->season);

            if ($plan->statusEnum() === PlanStatus::Published) {
                throw new DomainRuleViolation(
                    'KHATMAH_PLAN_PUBLISHED',
                    'Unpublish the plan before editing its schedule.',
                );
            }

            $calendar = $plan->season->calendar();
            $plan->items()->delete();

            foreach (ScheduleItemOrdering::assign($items) as $item) {
                $model = new KhatmahScheduleItem($item);
                $model->plan_id = $plan->getKey();
                $model->schedule_date = $calendar->dateFor((int) $item['day_number']);
                $model->save();
            }

            $this->audit->record($actor, 'khatmah_schedule.replaced', 'khatmah_plan', $plan->getKey(), $plan->season->mosque_id, [
                'item_count' => count($items),
            ]);

            return $plan->load('items');
        });
    }
}
