<?php

namespace App\Modules\Ramadan\Presentation\Http\Resources;

use App\Models\RamadanSeason;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RamadanSeason
 */
class SeasonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $calendar = $this->calendar();
        $now = new DateTimeImmutable(now()->toIso8601String());

        return [
            'id' => $this->id,
            'label' => $this->label,
            'hijri_year' => $this->hijri_year,
            'start_date' => $this->start_date->format('Y-m-d'),
            'end_date' => $this->end_date->format('Y-m-d'),
            'timezone' => $this->timezone,
            'status' => $this->status,
            'day_count' => $calendar->dayCount(),
            // "Today" in the season's timezone, computed from server time.
            'today' => [
                'date' => $calendar->localDate($now),
                'day_number' => $calendar->dayNumberAt($now),
            ],
        ];
    }
}
