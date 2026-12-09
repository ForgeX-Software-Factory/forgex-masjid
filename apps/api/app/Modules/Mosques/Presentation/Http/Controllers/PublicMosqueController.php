<?php

namespace App\Modules\Mosques\Presentation\Http\Controllers;

use App\Models\Mosque;
use App\Modules\Mosques\Application\ListPublicMosques;
use App\Modules\Mosques\Presentation\Http\Requests\ListMosquesRequest;
use App\Modules\Mosques\Presentation\Http\Resources\PublicMosqueResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicMosqueController
{
    public function index(ListMosquesRequest $request, ListPublicMosques $listMosques): AnonymousResourceCollection
    {
        return PublicMosqueResource::collection(
            $listMosques->handle($request->search(), $request->city(), $request->perPage()),
        );
    }

    public function show(string $slug): PublicMosqueResource
    {
        $mosque = Mosque::query()->publiclyVisible()->where('slug', $slug)->firstOrFail();

        return new PublicMosqueResource($mosque);
    }
}
