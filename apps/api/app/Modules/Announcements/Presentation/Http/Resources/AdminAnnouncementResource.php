<?php

namespace App\Modules\Announcements\Presentation\Http\Resources;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Staff view of an announcement. `notifications` (delivery counts) is
 * included on the single-announcement endpoints.
 *
 * @mixin Announcement
 */
class AdminAnnouncementResource extends JsonResource
{
    /** @var array{queued: int, sent: int, failed: int}|null */
    public ?array $deliverySummary = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mosque_id' => $this->mosque_id,
            'title' => $this->title,
            'body' => $this->body,
            'status' => $this->status,
            'effective_status' => $this->effectiveStatus()->value,
            'publish_at' => $this->publish_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'notify_followers' => $this->notify_followers,
            'notification_dispatched_at' => $this->notification_dispatched_at?->toIso8601String(),
            'notifications' => $this->when($this->deliverySummary !== null, fn () => $this->deliverySummary),
            'server_time' => now()->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
