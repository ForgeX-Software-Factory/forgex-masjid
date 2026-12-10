<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KhatmahScheduleItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'day_number',
        'schedule_date',
        'prayer_slot',
        'display_order',
        'juz_start',
        'juz_end',
        'ayah_start',
        'ayah_end',
        'reading_reference',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
            'display_order' => 'integer',
            'juz_start' => 'integer',
            'juz_end' => 'integer',
            'ayah_start' => 'integer',
            'ayah_end' => 'integer',
            'schedule_date' => 'date:Y-m-d',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(KhatmahPlan::class, 'plan_id');
    }
}
