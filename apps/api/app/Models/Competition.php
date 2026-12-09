<?php

namespace App\Models;

use App\Modules\Competitions\Domain\CompetitionStatus;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competition extends Model
{
    use HasUuids;

    protected $fillable = [
        'season_id',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'results_reveal_at',
        'max_attempts',
        'shuffle_questions',
        'shuffle_options',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'results_reveal_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'results_published_at' => 'immutable_datetime',
            'max_attempts' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
        ];
    }

    public function mosque(): BelongsTo
    {
        return $this->belongsTo(Mosque::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(RamadanSeason::class, 'season_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(CompetitionQuestion::class)->orderBy('display_order')->orderBy('created_at');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(CompetitionAttempt::class);
    }

    public function storedStatus(): CompetitionStatus
    {
        return CompetitionStatus::from($this->status);
    }

    public function effectiveStatus(?DateTimeInterface $now = null): CompetitionStatus
    {
        return CompetitionStatus::effective($this->storedStatus(), $this->starts_at, $this->ends_at, $now ?? now());
    }

    public function isOpen(?DateTimeInterface $now = null): bool
    {
        return $this->effectiveStatus($now) === CompetitionStatus::Open;
    }

    /**
     * Correct answers, explanations, scores and the leaderboard are shown only
     * once results are published and the optional reveal time has passed.
     */
    public function answersRevealed(?DateTimeInterface $now = null): bool
    {
        $now ??= now();

        return $this->storedStatus() === CompetitionStatus::ResultsPublished
            && ($this->results_reveal_at === null || $now >= $this->results_reveal_at);
    }

    /**
     * Competitions the public may see: not draft or archived, of an active mosque.
     *
     * @param  Builder<Competition>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->whereNotIn('status', [CompetitionStatus::Draft->value, CompetitionStatus::Archived->value])
            ->whereHas('mosque', fn (Builder $mosque) => $mosque->publiclyVisible());
    }
}
