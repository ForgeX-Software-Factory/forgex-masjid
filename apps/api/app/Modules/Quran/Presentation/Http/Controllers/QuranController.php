<?php

namespace App\Modules\Quran\Presentation\Http\Controllers;

use App\Modules\Quran\Domain\QuranStructure;
use Illuminate\Http\JsonResponse;

/** Read-only Qur'an structure for choosing ayah ranges. Contains no ayah text. */
class QuranController
{
    public function surahs(QuranStructure $quran): JsonResponse
    {
        return response()->json([
            'data' => array_map(static fn (array $surah): array => [
                'number' => $surah['number'],
                'name' => $surah['name'],
                'ayah_count' => $surah['ayahs'],
                'revelation' => $surah['revelation'],
            ], $quran->surahs()),
            'meta' => ['total_ayahs' => QuranStructure::TOTAL_AYAHS],
        ])->setPublic()->setMaxAge(86400);
    }
}
