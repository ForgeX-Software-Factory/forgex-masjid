<?php

namespace App\Modules\Quran\Domain;

use InvalidArgumentException;

/**
 * Splits the whole Qur'an into [$portions] consecutive ranges of about equal
 * reading length. Boundaries fall only where a division of [$unit] starts
 * (a mushaf page or a quarter-hizb), so every portion begins at a natural
 * stopping point and the ranges cover all 6236 ayahs exactly once.
 */
final class AyahDistribution
{
    public function __construct(private readonly QuranStructure $quran) {}

    /** @return list<AyahRange> */
    public function split(int $portions, DivisionUnit $unit): array
    {
        $starts = $this->quran->divisionStarts($unit);
        $divisions = count($starts);
        if ($portions < 1 || $portions > $divisions) {
            throw new InvalidArgumentException("Choose between 1 and {$divisions} portions for this division.");
        }

        $ranges = [];
        for ($k = 0; $k < $portions; $k++) {
            $from = intdiv($divisions * $k + intdiv($portions, 2), $portions);
            $to = intdiv($divisions * ($k + 1) + intdiv($portions, 2), $portions);
            $end = $to < $divisions ? $starts[$to] - 1 : QuranStructure::TOTAL_AYAHS;
            $ranges[] = new AyahRange($starts[$from], $end);
        }

        return $ranges;
    }
}
