<?php

namespace App\Modules\Announcements\Presentation\Http\Controllers;

use App\Models\Announcement;
use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\Announcements\Application\AnnouncementAdministration;
use App\Modules\Announcements\Application\AnnouncementLifecycle;
use App\Modules\Announcements\Presentation\Http\Requests\AnnouncementRequest;
use App\Modules\Announcements\Presentation\Http\Resources\AdminAnnouncementResource;
use App\Modules\Notifications\Domain\DeliveryStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AdminAnnouncementController
{
    private const PER_PAGE = 50;

    public function index(Request $request, Mosque $mosque): AnonymousResourceCollection
    {
        Gate::forUser($request->user())->authorize('publishAnnouncements', $mosque);

        return AdminAnnouncementResource::collection(
            $mosque->announcements()
                ->orderByRaw('publish_at IS NULL DESC')
                ->orderByDesc('publish_at')
                ->orderByDesc('created_at')
                ->paginate(self::PER_PAGE),
        );
    }

    public function store(AnnouncementRequest $request, Mosque $mosque, AnnouncementAdministration $administration): JsonResponse
    {
        $announcement = $administration->create($this->user($request), $mosque, $request->announcementData());

        return $this->resource($announcement)->response()->setStatusCode(201);
    }

    public function show(Request $request, Announcement $announcement): AdminAnnouncementResource
    {
        $this->authorize($request, $announcement);

        return $this->resource($announcement);
    }

    public function update(
        AnnouncementRequest $request,
        Announcement $announcement,
        AnnouncementAdministration $administration,
    ): AdminAnnouncementResource {
        return $this->resource($administration->update($this->user($request), $announcement, $request->announcementData()));
    }

    public function publish(Request $request, Announcement $announcement, AnnouncementLifecycle $lifecycle): AdminAnnouncementResource
    {
        $this->authorize($request, $announcement);

        return $this->resource($lifecycle->publish($this->user($request), $announcement));
    }

    public function unpublish(Request $request, Announcement $announcement, AnnouncementLifecycle $lifecycle): AdminAnnouncementResource
    {
        $this->authorize($request, $announcement);

        return $this->resource($lifecycle->unpublish($this->user($request), $announcement));
    }

    public function archive(Request $request, Announcement $announcement, AnnouncementLifecycle $lifecycle): AdminAnnouncementResource
    {
        $this->authorize($request, $announcement);

        return $this->resource($lifecycle->archive($this->user($request), $announcement));
    }

    private function authorize(Request $request, Announcement $announcement): void
    {
        Gate::forUser($request->user())->authorize('publishAnnouncements', $announcement->mosque);
    }

    private function resource(Announcement $announcement): AdminAnnouncementResource
    {
        $announcement = $announcement->fresh() ?? $announcement;
        $counts = $announcement->deliveries()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $resource = new AdminAnnouncementResource($announcement);
        $resource->deliverySummary = [
            'queued' => (int) ($counts[DeliveryStatus::Queued->value] ?? 0),
            'sent' => (int) ($counts[DeliveryStatus::Sent->value] ?? 0),
            'failed' => (int) ($counts[DeliveryStatus::Failed->value] ?? 0),
        ];

        return $resource;
    }

    private function user(Request $request): UserProfile
    {
        /** @var UserProfile $user */
        $user = $request->user();

        return $user;
    }
}
