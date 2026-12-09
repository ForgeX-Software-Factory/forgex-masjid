<?php

namespace App\Modules\Follows\Application;

use App\Models\Mosque;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class FollowMosque
{
    /** Idempotent: following an already-followed mosque succeeds without change. */
    public function handle(UserProfile $user, Mosque $mosque): void
    {
        if (! $mosque->statusEnum()->isPubliclyVisible()) {
            throw (new ModelNotFoundException)->setModel(Mosque::class);
        }

        DB::table('mosque_follows')->insertOrIgnore([
            'mosque_id' => $mosque->getKey(),
            'user_profile_id' => $user->getKey(),
            'created_at' => now(),
        ]);
    }
}
