<?php

namespace App\Modules\Mosques\Presentation\Http\Controllers;

use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\AccessControl\Application\MosquePermissionChecker;
use App\Modules\Mosques\Application\CreateMosque;
use App\Modules\Mosques\Application\ListManagedMosques;
use App\Modules\Mosques\Application\UpdateMosque;
use App\Modules\Mosques\Presentation\Http\Requests\ListMosquesRequest;
use App\Modules\Mosques\Presentation\Http\Requests\StoreMosqueRequest;
use App\Modules\Mosques\Presentation\Http\Requests\UpdateMosqueRequest;
use App\Modules\Mosques\Presentation\Http\Resources\AdminMosqueResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AdminMosqueController
{
    public function __construct(private readonly MosquePermissionChecker $permissions) {}

    public function index(ListMosquesRequest $request, ListManagedMosques $listMosques): AnonymousResourceCollection
    {
        $user = $this->user($request);
        $page = $listMosques->handle($user, $request->search(), $request->status(), $request->perPage());
        $permissions = $this->permissions->permissionsByMosque(
            $user,
            $page->getCollection()->map(fn (Mosque $mosque): string => $mosque->getKey())->all(),
        );

        $page->setCollection($page->getCollection()->map(
            fn (Mosque $mosque) => (new AdminMosqueResource($mosque))->withPermissions($permissions[$mosque->getKey()] ?? []),
        ));

        return AdminMosqueResource::collection($page);
    }

    public function show(Request $request, Mosque $mosque): AdminMosqueResource
    {
        $user = $this->user($request);
        Gate::forUser($user)->authorize('view', $mosque);

        return $this->resource($user, $mosque);
    }

    public function store(StoreMosqueRequest $request, CreateMosque $createMosque): JsonResponse
    {
        $user = $this->user($request);
        $mosque = $createMosque->handle($user, $request->validated());

        return $this->resource($user, $mosque)->response()->setStatusCode(201);
    }

    public function update(UpdateMosqueRequest $request, Mosque $mosque, UpdateMosque $updateMosque): AdminMosqueResource
    {
        $user = $this->user($request);

        return $this->resource($user, $updateMosque->handle($user, $mosque, $request->validated()));
    }

    private function resource(UserProfile $user, Mosque $mosque): AdminMosqueResource
    {
        $permissions = $this->permissions->permissionsByMosque($user, [$mosque->getKey()]);

        return (new AdminMosqueResource($mosque))->withPermissions($permissions[$mosque->getKey()] ?? []);
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
