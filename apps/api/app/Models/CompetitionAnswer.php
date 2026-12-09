<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A selected option. is_correct and awarded_points are calculated by the server on submit. */
class CompetitionAnswer extends Model
{
    use HasUuids;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'awarded_points' => 'decimal:2',
            'answered_at' => 'immutable_datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(CompetitionAttempt::class, 'attempt_id');
    }
}
