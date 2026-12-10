<?php

namespace App\Modules\Ramadan\Application;

use App\Modules\Quran\Domain\AyahDistribution;
use App\Modules\Quran\Domain\DivisionUnit;
use App\Modules\Quran\Domain\QuranStructure;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use InvalidArgumentException;

/**
 * Proposes schedule rows that read the whole Qur'an once over the chosen days
 * and sessions, in portions of about equal length. Nothing is saved: the
 * administrator reviews and adjusts the rows, then saves them as the schedule.
 */
class ProposeAyahSchedule
{
    public function __construct(private readonly QuranStructure $quran) {}

    /**
     * @param  list<string>  $sessions  prayer slots, in reading order within a day
     * @return list<array{day_number: int, prayer_slot: string, display_order: int, ayah_start: array{surah: int, ayah: int}, ayah_end: array{surah: int, ayah: int}}>
     */
    public function propose(int $firstDay, int $days, array $sessions, DivisionUnit $unit): array
    {
        try {
            $ranges = (new AyahDistribution($this->quran))->split($days * count($sessions), $unit);
        } catch (InvalidArgumentException $exception) {
            throw new DomainRuleViolation('KHATMAH_TOO_MANY_PORTIONS', $exception->getMessage());
        }

        $rows = [];
        foreach ($ranges as $index => $range) {
            $session = $index % count($sessions);
            $rows[] = [
                'day_number' => $firstDay + intdiv($index, count($sessions)),
                'prayer_slot' => $sessions[$session],
                'display_order' => $session + 1,
                'ayah_start' => $this->quran->locate($range->start),
                'ayah_end' => $this->quran->locate($range->end),
            ];
        }

        return $rows;
    }
}
