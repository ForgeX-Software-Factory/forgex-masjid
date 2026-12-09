<?php

namespace App\Modules\AccessControl\Presentation\Http\Controllers;

use App\Models\Mosque;
use App\Models\MosqueMembership;
use App\Models\UserProfile;
use App\Modules\AccessControl\Application\AssignMosqueMember;
use App\Modules\AccessControl\Application\UpdateMosqueMembership;
use App\Modules\AccessControl\Presentation\Http\Requests\StoreMosqueMemberRequest;
use App\Modules\AccessControl\Presentation\Http\Requests\UpdateMosqueMemberRequest;
use App\Modules\AccessControl\Presentation\Http\Resources\MosqueMemberResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class MosqueMemberController
{
    private const PER_PAGE = 50;

    public function index(Request $request, Mosque $mosque): AnonymousResourceCollection
    {
        Gate::forUser($request->user())->authorize('manageMembers', $mosque);

        $memberships = $mosque->memberships()
            ->with(['role', 'userProfile'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return MosqueMemberResource::collection($memberships);
    }

    public function store(StoreMosqueMemberRequest $request, Mosque $mosque, AssignMosqueMember $assign): JsonResponse
    {
        $membership = $assign->handle(
            $this->user($request),
            $mosque,
            (string) $request->validated('user_profile_id'),
            (string) $request->validated('role_code'),
        );

        return (new MosqueMemberResource($membership))->response()->setStatusCode(201);
    }

    public function update(
        UpdateMosqueMemberRequest $request,
        Mosque $mosque,
        MosqueMembership $membership,
        UpdateMosqueMembership $update,
    ): MosqueMemberResource {
        return new MosqueMemberResource($update->handle($this->user($request), $membership, $request->validated()));
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
