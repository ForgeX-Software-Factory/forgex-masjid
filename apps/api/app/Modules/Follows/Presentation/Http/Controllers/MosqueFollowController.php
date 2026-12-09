<?php

namespace App\Modules\Follows\Presentation\Http\Controllers;

use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\Follows\Application\FollowMosque;
use App\Modules\Follows\Application\ListFollowedMosques;
use App\Modules\Follows\Application\UnfollowMosque;
use App\Modules\Mosques\Presentation\Http\Requests\ListMosquesRequest;
use App\Modules\Mosques\Presentation\Http\Resources\FollowedMosqueResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MosqueFollowController
{
    public function index(ListMosquesRequest $request, ListFollowedMosques $list): AnonymousResourceCollection
    {
        return FollowedMosqueResource::collection($list->handle($this->user($request), $request->perPage()));
    }

    public function store(Request $request, Mosque $mosque, FollowMosque $follow): JsonResponse
    {
        $follow->handle($this->user($request), $mosque);

        return response()->json(['data' => ['mosque_id' => $mosque->getKey(), 'following' => true]]);
    }

    public function destroy(Request $request, Mosque $mosque, UnfollowMosque $unfollow): Response
    {
        $unfollow->handle($this->user($request), $mosque);

        return response()->noContent();
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
