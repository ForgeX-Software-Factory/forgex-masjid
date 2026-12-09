<?php

namespace App\Models;

use App\Modules\Mosques\Domain\MosqueStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mosque extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'logo_path',
        'address_text',
        'city',
        'country_code',
        'latitude',
        'longitude',
        'timezone',
        'public_phone',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(MosqueMembership::class);
    }

    public function ramadanSeasons(): HasMany
    {
        return $this->hasMany(RamadanSeason::class);
    }

    public function competitions(): HasMany
    {
        return $this->hasMany(Competition::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(UserProfile::class, 'mosque_follows')
            ->withPivot('created_at');
    }

    public function statusEnum(): MosqueStatus
    {
        return MosqueStatus::from($this->status);
    }

    /** @param  Builder<Mosque>  $query */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('status', MosqueStatus::Active->value);
    }
}
