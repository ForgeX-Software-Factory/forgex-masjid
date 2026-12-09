<?php

namespace Tests\Concerns;

use App\Models\Announcement;
use App\Models\DeviceToken;
use App\Models\Mosque;
use App\Models\UserProfile;
use Illuminate\Support\Str;

trait InteractsWithAnnouncements
{
    /**
     * An announcement. By default it is published and visible now (published
     * an hour ago, no expiry).
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function announcement(Mosque $mosque, string $status = 'published', array $attributes = []): Announcement
    {
        $announcement = new Announcement([
            'title' => 'درس بعد العشاء',
            'body' => 'يقام درس في التفسير بعد صلاة العشاء.',
            'publish_at' => now()->subHour(),
            ...$attributes,
        ]);
        $announcement->mosque_id = $mosque->getKey();
        $announcement->status = $status;
        $announcement->save();

        return $announcement;
    }

    protected function deviceToken(UserProfile $user, ?string $token = null, bool $revoked = false): DeviceToken
    {
        $model = new DeviceToken;
        $model->user_profile_id = $user->getKey();
        $model->token = $token ?? 'fcm-token-'.Str::random(40);
        $model->platform = 'android';
        $model->last_seen_at = now();
        $model->revoked_at = $revoked ? now() : null;
        $model->save();

        return $model;
    }

    protected function follow(UserProfile $user, Mosque $mosque): void
    {
        $mosque->followers()->attach($user->getKey(), ['created_at' => now()]);
    }
}
