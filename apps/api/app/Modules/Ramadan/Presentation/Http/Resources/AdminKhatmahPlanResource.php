<?php

namespace App\Modules\Ramadan\Presentation\Http\Resources;

use App\Models\KhatmahPlan;
use App\Models\KhatmahScheduleItem;
use App\Modules\Quran\Domain\AyahCoverage;
use App\Modules\Quran\Domain\AyahRange;
use App\Modules\Quran\Domain\QuranStructure;
use App\Modules\Quran\Presentation\Http\Resources\AyahRangeResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KhatmahPlan
 */
class AdminKhatmahPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'season_id' => $this->season_id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'season' => $this->whenLoaded('season', fn () => new SeasonResource($this->season)),
            'items' => ScheduleItemResource::collection($this->whenLoaded('items')),
            'coverage' => $this->whenLoaded('items', fn (): array => $this->coverage()),
        ];
    }

    /**
     * Whether the rows with ayah ranges read the whole Qur'an exactly once.
     * Gaps and overlaps are capped so a broken plan stays a small payload.
     *
     * @return array<string, mixed>
     */
    private function coverage(): array
    {
        $ranges = $this->items
            ->filter(fn (KhatmahScheduleItem $item): bool => $item->ayah_start !== null)
            ->map(fn (KhatmahScheduleItem $item): AyahRange => new AyahRange($item->ayah_start, $item->ayah_end))
            ->values()
            ->all();
        $coverage = AyahCoverage::of($ranges);

        return [
            'total_ayahs' => QuranStructure::TOTAL_AYAHS,
            'covered_ayahs' => $coverage->covered,
            'is_complete' => $coverage->isComplete(),
            'gaps' => array_map(AyahRangeResource::make(...), array_slice($coverage->gaps, 0, 10)),
            'overlaps' => array_map(AyahRangeResource::make(...), array_slice($coverage->overlaps, 0, 10)),
        ];
    }
}
