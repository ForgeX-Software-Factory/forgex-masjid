<?php

namespace App\Modules\Ramadan\Presentation\Http\Resources;

use App\Models\KhatmahScheduleItem;
use App\Modules\Quran\Domain\AyahRange;
use App\Modules\Quran\Presentation\Http\Resources\AyahRangeResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KhatmahScheduleItem
 */
class ScheduleItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'day_number' => $this->day_number,
            'schedule_date' => $this->schedule_date?->format('Y-m-d'),
            'prayer_slot' => $this->prayer_slot,
            'display_order' => $this->display_order,
            'juz_start' => $this->juz_start,
            'juz_end' => $this->juz_end,
            'ayah_range' => $this->ayah_start === null
                ? null
                : AyahRangeResource::make(new AyahRange($this->ayah_start, $this->ayah_end), withText: true),
            'reading_reference' => $this->reading_reference,
            'notes' => $this->notes,
        ];
    }
}
