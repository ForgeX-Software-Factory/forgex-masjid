<?php

namespace App\Models;

use App\Modules\Competitions\Domain\AttemptStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Participant attempt. Status, timestamps and scores are written by the server only. */
class CompetitionAttempt extends Model
{
    use HasUuids;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'started_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime',
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
        ];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(UserProfile::class, 'user_profile_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(CompetitionAnswer::class, 'attempt_id');
    }

    public function statusEnum(): AttemptStatus
    {
        return AttemptStatus::from($this->status);
    }
}
