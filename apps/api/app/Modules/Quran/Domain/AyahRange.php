<?php

namespace App\Modules\Quran\Domain;

use InvalidArgumentException;

/** A contiguous run of ayahs in mushaf order, by global position (1..6236). */
final readonly class AyahRange
{
    public function __construct(public int $start, public int $end)
    {
        if ($start < 1 || $end > QuranStructure::TOTAL_AYAHS || $end < $start) {
            throw new InvalidArgumentException("Invalid ayah range {$start}..{$end}.");
        }
    }

    public function count(): int
    {
        return $this->end - $this->start + 1;
    }
}
