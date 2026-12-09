<?php

namespace App\Models;

use App\Modules\Ramadan\Domain\SeasonCalendar;
use App\Modules\Ramadan\Domain\SeasonStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RamadanSeason extends Model
{
    use HasUuids;

    protected $fillable = [
        'label',
        'hijri_year',
        'start_date',
        'end_date',
        'timezone',
    ];

    protected function casts(): array
    {
        return [
            'hijri_year' => 'integer',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
        ];
    }

    public function mosque(): BelongsTo
    {
        return $this->belongsTo(Mosque::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(KhatmahPlan::class, 'season_id');
    }

    public function statusEnum(): SeasonStatus
    {
        return SeasonStatus::from($this->status);
    }

    public function calendar(): SeasonCalendar
    {
        return new SeasonCalendar(
            $this->start_date->format('Y-m-d'),
            $this->end_date->format('Y-m-d'),
            $this->timezone,
        );
    }
}
