<?php

namespace App\Modules\Quran\Presentation\Http\Resources;

use App\Modules\Quran\Domain\AyahRange;
use App\Modules\Quran\Domain\QuranStructure;

/** Serialises a range as surah/ayah points with the source surah names. */
final class AyahRangeResource
{
    /** @return array{start: array{surah: int, ayah: int, surah_name: string}, end: array{surah: int, ayah: int, surah_name: string}, ayah_count: int} */
    public static function make(AyahRange $range): array
    {
        $quran = app(QuranStructure::class);

        return [
            'start' => self::point($quran, $range->start),
            'end' => self::point($quran, $range->end),
            'ayah_count' => $range->count(),
        ];
    }

    /** @return array{surah: int, ayah: int, surah_name: string} */
    private static function point(QuranStructure $quran, int $position): array
    {
        $location = $quran->locate($position);

        return $location + ['surah_name' => $quran->surahName($location['surah'])];
    }
}
