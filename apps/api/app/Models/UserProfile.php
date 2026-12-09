<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class UserProfile extends Authenticatable
{
    use HasUuids;

    protected $table = 'user_profiles';

    protected $fillable = [
        'auth_user_id',
        'display_name',
        'preferred_locale',
    ];

    protected $hidden = [];

    public function platformRoles(): BelongsToMany
    {
        return $this->belongsToMany(
            PlatformRole::class,
            'platform_user_roles',
            'user_profile_id',
            'platform_role_id',
        );
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(MosqueMembership::class);
    }

    public function hasPlatformRole(string $code): bool
    {
        return $this->platformRoles()->where('code', $code)->exists();
    }
}
