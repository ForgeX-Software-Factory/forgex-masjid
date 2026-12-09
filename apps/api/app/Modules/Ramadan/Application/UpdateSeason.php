<?php

namespace App\Modules\Ramadan\Application;

use App\Models\KhatmahScheduleItem;
use App\Models\RamadanSeason;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Ramadan\Domain\SeasonStatus;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

class UpdateSeason
{
    private const CALENDAR_FIELDS = ['start_date', 'end_date', 'timezone'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $changes  Validated attributes; may include status.
     */
    public function handle(UserProfile $actor, RamadanSeason $season, array $changes, bool $allowOverlap = false): RamadanSeason
    {
        return DB::transaction(function () use ($actor, $season, $changes, $allowOverlap): RamadanSeason {
            $season = RamadanSeason::query()->lockForUpdate()->findOrFail($season->getKey());
            $current = $season->statusEnum();
            RamadanGuards::assertNotArchived($season);

            $target = isset($changes['status']) ? SeasonStatus::from($changes['status']) : $current;
            unset($changes['status']);

            if (! $current->canTransitionTo($target)) {
                throw new DomainRuleViolation(
                    'INVALID_STATUS_TRANSITION',
                    "A season cannot move from {$current->value} to {$target->value}.",
                );
            }

            $season->fill($changes);
            $calendarChanged = $season->isDirty(self::CALENDAR_FIELDS);

            if ($calendarChanged && $current !== SeasonStatus::Draft) {
                throw new DomainRuleViolation(
                    'SEASON_DATES_LOCKED',
                    'Dates and timezone can only change while the season is a draft.',
                );
            }

            if ($season->end_date->lt($season->start_date)) {
                throw new DomainRuleViolation('INVALID_SEASON_DATES', 'The season must end on or after its start date.');
            }

            if ($calendarChanged) {
                $this->reconcileSchedule($season);
            }

            if ($target === SeasonStatus::Published && $current !== SeasonStatus::Published && ! $allowOverlap) {
                $this->assertNoOverlap($season);
            }

            $season->status = $target->value;
            $changedFields = array_keys($season->getDirty());

            if ($changedFields === []) {
                return $season;
            }

            $season->save();

            $this->audit->record($actor, 'ramadan_season.updated', 'ramadan_season', $season->getKey(), $season->mosque_id, [
                'fields' => $changedFields,
            ]);

            if ($target !== $current) {
                $this->audit->record($actor, 'ramadan_season.status_changed', 'ramadan_season', $season->getKey(), $season->mosque_id, [
                    'from' => $current->value,
                    'to' => $target->value,
                    'overlap_approved' => $allowOverlap,
                ]);
            }

            return $season;
        });
    }

    /** Keeps every schedule item inside the season and its date in step with its day number. */
    private function reconcileSchedule(RamadanSeason $season): void
    {
        $calendar = $season->calendar();
        $items = KhatmahScheduleItem::query()
            ->whereIn('plan_id', $season->plans()->select('id'))
            ->get();

        $outside = $items->first(fn (KhatmahScheduleItem $item): bool => ! $calendar->contains($item->day_number));

        if ($outside !== null) {
            throw new DomainRuleViolation(
                'SCHEDULE_OUTSIDE_SEASON',
                "Day {$outside->day_number} of an existing schedule would fall outside the new dates.",
            );
        }

        foreach ($items as $item) {
            $item->schedule_date = $calendar->dateFor($item->day_number);
            $item->save();
        }
    }

    private function assertNoOverlap(RamadanSeason $season): void
    {
        $overlapping = RamadanSeason::query()
            ->where('mosque_id', $season->mosque_id)
            ->whereKeyNot($season->getKey())
            ->where('status', SeasonStatus::Published->value)
            ->whereDate('start_date', '<=', $season->end_date->format('Y-m-d'))
            ->whereDate('end_date', '>=', $season->start_date->format('Y-m-d'))
            ->exists();

        if ($overlapping) {
            throw new DomainRuleViolation(
                'SEASON_OVERLAP',
                'Another published season of this mosque overlaps these dates. A platform administrator must approve the overlap.',
            );
        }
    }
}
