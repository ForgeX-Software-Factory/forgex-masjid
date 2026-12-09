<?php

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController
{
    public function show(Request $request): JsonResponse
    {
        /** @var UserProfile $profile */
        $profile = $request->user();

        return response()->json([
            'data' => [
                'id' => $profile->id,
                'display_name' => $profile->display_name,
                'preferred_locale' => $profile->preferred_locale,
                'is_platform_admin' => $profile->isPlatformAdmin(),
            ],
        ]);
    }
}
