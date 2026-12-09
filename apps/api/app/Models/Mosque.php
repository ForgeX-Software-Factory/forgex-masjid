<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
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

    public function memberships(): HasMany
    {
        return $this->hasMany(MosqueMembership::class);
    }
}
