<?php

namespace App\Modules\Notifications\Presentation\Http\Controllers;

use App\Models\UserProfile;
use App\Modules\Notifications\Application\DeviceTokenRegistry;
use App\Modules\Notifications\Presentation\Http\Requests\DeviceTokenRequest;
use App\Modules\Notifications\Presentation\Http\Resources\DeviceTokenResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DeviceTokenController
{
    /** 201 when the token is new, 200 when an existing registration was refreshed or moved to the caller. */
    public function store(DeviceTokenRequest $request, DeviceTokenRegistry $registry): JsonResponse
    {
        [$token, $created] = $registry->register($this->user($request), $request->string('token')->value(), $request->string('platform')->value());

        return (new DeviceTokenResource($token))->response()->setStatusCode($created ? 201 : 200);
    }

    /** Tokens of other users are reported as not found. */
    public function destroy(Request $request, string $deviceToken, DeviceTokenRegistry $registry): Response
    {
        abort_unless($registry->unregister($this->user($request), $deviceToken), 404);

        return response()->noContent();
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
