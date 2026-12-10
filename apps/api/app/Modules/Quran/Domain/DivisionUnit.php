<?php

namespace App\Modules\Quran\Domain;

/** Traditional divisions of the mushaf used to place reading boundaries. */
enum DivisionUnit: string
{
    case Juz = 'juz';
    case Page = 'page';
    case HizbQuarter = 'hizb_quarter';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $unit): string => $unit->value, self::cases());
    }
}
