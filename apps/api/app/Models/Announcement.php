<?php

namespace App\Models;

use App\Modules\Announcements\Domain\AnnouncementStatus;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    use HasUuids;

    protected $fillable = [
        'title',
        'body',
        'publish_at',
        'expires_at',
        'notify_followers',
    ];

    protected function casts(): array
    {
        return [
            'publish_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'notification_dispatched_at' => 'immutable_datetime',
            'notify_followers' => 'boolean',
        ];
    }

    public function mosque(): BelongsTo
    {
        return $this->belongsTo(Mosque::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NotificationDelivery::class);
    }

    public function storedStatus(): AnnouncementStatus
    {
        return AnnouncementStatus::from($this->status);
    }

    public function effectiveStatus(?DateTimeInterface $now = null): AnnouncementStatus
    {
        return AnnouncementStatus::effective($this->storedStatus(), $this->publish_at, $this->expires_at, $now ?? now());
    }

    public function isVisible(?DateTimeInterface $now = null): bool
    {
        return $this->effectiveStatus($now) === AnnouncementStatus::Published;
    }

    /**
     * Published and inside the publication window at [$now] (FR-06).
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeCurrentlyVisible(Builder $query, ?DateTimeInterface $now = null): void
    {
        $now ??= now();

        $query->where('status', AnnouncementStatus::Published->value)
            ->where(fn (Builder $q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now));
    }

    /**
     * Currently visible announcements of a publicly visible mosque.
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->currentlyVisible()->whereHas('mosque', fn (Builder $mosque) => $mosque->publiclyVisible());
    }
}
