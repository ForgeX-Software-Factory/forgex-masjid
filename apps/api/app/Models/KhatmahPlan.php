<?php

namespace App\Models;

use App\Modules\Ramadan\Domain\PlanStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KhatmahPlan extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'immutable_datetime',
        ];
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(RamadanSeason::class, 'season_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KhatmahScheduleItem::class, 'plan_id')
            ->orderBy('day_number')
            ->orderBy('display_order');
    }

    public function statusEnum(): PlanStatus
    {
        return PlanStatus::from($this->status);
    }
}
