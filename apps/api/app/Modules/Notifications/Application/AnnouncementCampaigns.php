<?php

namespace App\Modules\Notifications\Application;

use App\Models\Announcement;
use App\Models\NotificationDelivery;
use App\Modules\Announcements\Domain\AnnouncementStatus;
use App\Modules\Notifications\Application\Jobs\SendAnnouncementCampaign;
use App\Modules\Notifications\Application\Jobs\SendPushDelivery;
use App\Modules\Notifications\Domain\DeliveryStatus;
use Illuminate\Support\Facades\DB;

/**
 * Starts the follower notification campaign of an announcement exactly once:
 * when it is published, notification is requested and it is visible now.
 * The claim (`notification_dispatched_at`) is a conditional update, so
 * concurrent publishes and scheduler runs cannot start it twice.
 */
class AnnouncementCampaigns
{
    /** Minutes a queued delivery may sit untouched before the scheduler queues it again. */
    public const STALE_DELIVERY_MINUTES = 30;

    public static function campaignKey(Announcement $announcement): string
    {
        return 'announcement:'.$announcement->getKey();
    }

    public function dispatchIfDue(Announcement $announcement): bool
    {
        if (! $announcement->notify_followers || ! $announcement->isVisible()) {
            return false;
        }

        // Claim and queue together: if queueing fails the claim rolls back and
        // the scheduler picks the announcement up again.
        return DB::transaction(function () use ($announcement): bool {
            $claimed = Announcement::query()
                ->whereKey($announcement->getKey())
                ->where('notify_followers', true)
                ->whereNull('notification_dispatched_at')
                ->currentlyVisible()
                ->update(['notification_dispatched_at' => now()]);

            if ($claimed !== 1) {
                return false;
            }

            SendAnnouncementCampaign::dispatch($announcement->getKey());

            return true;
        });
    }

    /** Scheduler entry point: announcements whose publish time has arrived. Returns how many were started. */
    public function dispatchAllDue(): int
    {
        $started = 0;

        Announcement::query()
            ->where('status', AnnouncementStatus::Published->value)
            ->where('notify_followers', true)
            ->whereNull('notification_dispatched_at')
            ->currentlyVisible()
            ->orderBy('publish_at')
            ->limit(100)
            ->get()
            ->each(function (Announcement $announcement) use (&$started): void {
                $started += $this->dispatchIfDue($announcement) ? 1 : 0;
            });

        return $started;
    }

    /**
     * Re-queues deliveries whose worker died (stale claim) or whose job was
     * lost. Sending stays safe: the delivery is claimed again before sending.
     */
    public function requeueStaleDeliveries(): int
    {
        $ids = NotificationDelivery::query()
            ->where('status', DeliveryStatus::Queued->value)
            ->where('updated_at', '<', now()->subMinutes(self::STALE_DELIVERY_MINUTES))
            ->orderBy('updated_at')
            ->limit(500)
            ->pluck('id');

        $ids->each(fn (string $id) => SendPushDelivery::dispatch($id));

        return $ids->count();
    }
}
