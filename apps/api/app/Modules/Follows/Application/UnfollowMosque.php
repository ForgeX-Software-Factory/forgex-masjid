<?php

namespace App\Modules\Follows\Application;

use App\Models\Mosque;
use App\Models\UserProfile;
use Illuminate\Support\Facades\DB;

class UnfollowMosque
{
    /** Idempotent, and allowed regardless of mosque status so users can always leave. */
    public function handle(UserProfile $user, Mosque $mosque): void
    {
        DB::table('mosque_follows')
            ->where('mosque_id', $mosque->getKey())
            ->where('user_profile_id', $user->getKey())
            ->delete();
    }
}
