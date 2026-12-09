<?php

namespace App\Modules\Announcements\Presentation\Http\Resources;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A currently visible announcement. No drafts, staff fields or delivery data.
 *
 * @mixin Announcement
 */
class PublicAnnouncementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mosque' => $this->whenLoaded('mosque', fn () => [
                'id' => $this->mosque->id,
                'slug' => $this->mosque->slug,
                'name' => $this->mosque->name,
            ]),
            'title' => $this->title,
            'body' => $this->body,
            'publish_at' => $this->publish_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }
}
