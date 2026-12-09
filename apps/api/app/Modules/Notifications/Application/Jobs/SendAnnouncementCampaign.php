<?php

namespace App\Modules\Notifications\Application\Jobs;

use App\Models\Announcement;
use App\Models\NotificationDelivery;
use App\Modules\Notifications\Application\AnnouncementCampaigns;
use App\Modules\Notifications\Application\PushGateway;
use App\Modules\Notifications\Domain\DeliveryStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Fans an announcement out to the mosque's followers that have an active
 * device. One delivery row per person (unique per campaign), so re-running
 * this job never creates or sends duplicates.
 */
class SendAnnouncementCampaign implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public const CHUNK = 500;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public readonly string $announcementId) {}

    public function handle(PushGateway $push): void
    {
        $announcement = Announcement::query()->with('mosque')->find($this->announcementId);
        if ($announcement === null || ! $announcement->isVisible() || ! $announcement->mosque->statusEnum()->isPubliclyVisible()) {
            return;
        }

        if (! $push->isConfigured()) {
            Log::warning('Push notifications are not configured; announcement campaign skipped.', [
                'announcement_id' => $announcement->getKey(),
            ]);

            return;
        }

        $campaignKey = AnnouncementCampaigns::campaignKey($announcement);

        DB::table('mosque_follows')
            ->where('mosque_follows.mosque_id', $announcement->mosque_id)
            ->whereExists(fn ($tokens) => $tokens->selectRaw('1')->from('device_tokens')
                ->whereColumn('device_tokens.user_profile_id', 'mosque_follows.user_profile_id')
                ->whereNull('device_tokens.revoked_at'))
            ->select('mosque_follows.user_profile_id')
            ->orderBy('mosque_follows.user_profile_id')
            ->chunk(self::CHUNK, function (Collection $follows) use ($announcement, $campaignKey): void {
                $userIds = $follows->pluck('user_profile_id')->all();
                $this->createDeliveries($announcement, $campaignKey, $userIds);

                NotificationDelivery::query()
                    ->where('campaign_key', $campaignKey)
                    ->whereIn('user_profile_id', $userIds)
                    ->where('status', DeliveryStatus::Queued->value)
                    ->pluck('id')
                    ->each(fn (string $deliveryId) => SendPushDelivery::dispatch($deliveryId));
            });
    }

    /**
     * @param  list<string>  $userIds
     */
    private function createDeliveries(Announcement $announcement, string $campaignKey, array $userIds): void
    {
        $now = now();

        NotificationDelivery::query()->insertOrIgnore(array_map(static fn (string $userId): array => [
            'id' => (string) Str::uuid7(),
            'user_profile_id' => $userId,
            'mosque_id' => $announcement->mosque_id,
            'announcement_id' => $announcement->getKey(),
            'campaign_key' => $campaignKey,
            'status' => DeliveryStatus::Queued->value,
            'attempts' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ], $userIds));
    }
}
