<?php

namespace App\Modules\Announcements\Presentation\Http\Controllers;

use App\Models\Announcement;
use App\Models\Mosque;
use App\Modules\Announcements\Presentation\Http\Resources\PublicAnnouncementResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Only published announcements inside their publication window (FR-06). */
class PublicAnnouncementController
{
    private const PER_PAGE = 20;

    public function index(string $slug): AnonymousResourceCollection
    {
        $mosque = Mosque::query()->publiclyVisible()->where('slug', $slug)->firstOrFail();

        return PublicAnnouncementResource::collection(
            Announcement::query()->currentlyVisible()
                ->where('mosque_id', $mosque->getKey())
                ->orderByDesc('publish_at')->orderByDesc('id')
                ->paginate(self::PER_PAGE),
        );
    }

    /** Used by notification deep links. Anything not currently visible is 404. */
    public function show(string $announcement): PublicAnnouncementResource
    {
        $model = Announcement::query()->publiclyVisible()->whereKey($announcement)->with('mosque')->firstOrFail();

        return new PublicAnnouncementResource($model);
    }
}
