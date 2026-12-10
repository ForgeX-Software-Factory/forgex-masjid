<?php

namespace App\Modules\Quran\Presentation\Http\Resources;

use App\Modules\Quran\Domain\AyahRange;
use App\Modules\Quran\Domain\QuranStructure;
use App\Modules\Quran\Domain\QuranText;

/**
 * Serialises a range as surah/ayah points with the source surah names and
 * revelation type. With [$withText] and quran.text.enabled, each point also
 * carries the verbatim text of that ayah (the range's opening and closing
 * ayahs only).
 */
final class AyahRangeResource
{
    /** @return array{start: array<string, int|string>, end: array<string, int|string>, ayah_count: int} */
    public static function make(AyahRange $range, bool $withText = false): array
    {
        $quran = app(QuranStructure::class);
        $text = $withText && config('quran.text.enabled') ? app(QuranText::class) : null;

        return [
            'start' => self::point($quran, $text, $range->start),
            'end' => self::point($quran, $text, $range->end),
            'ayah_count' => $range->count(),
        ];
    }

    /** @return array<string, int|string> */
    private static function point(QuranStructure $quran, ?QuranText $text, int $position): array
    {
        $location = $quran->locate($position);
        $point = $location + [
            'surah_name' => $quran->surahName($location['surah']),
            'revelation' => $quran->revelation($location['surah']),
        ];
        if ($text !== null) {
            $point['text'] = $text->ayah($position);
        }

        return $point;
    }
}
