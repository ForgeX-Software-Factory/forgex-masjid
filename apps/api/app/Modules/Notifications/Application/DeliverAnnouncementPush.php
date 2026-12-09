<?php

namespace App\Modules\Notifications\Application;

use App\Models\Announcement;
use App\Models\DeviceToken;
use App\Models\NotificationDelivery;
use App\Modules\Notifications\Domain\DeliveryStatus;
use App\Modules\Notifications\Domain\PushMessage;
use App\Modules\Notifications\Domain\PushOutcome;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sends one queued delivery to every active device of its recipient.
 *
 * - A worker claims the delivery first, so two workers never send it twice;
 *   a claim older than CLAIM_TIMEOUT_MINUTES (crashed worker) can be retaken.
 * - Invalid tokens are revoked and never retried.
 * - Transient failures are retried until MAX_ATTEMPTS, then marked failed.
 * - Once any device accepted the message the delivery is sent and is not retried,
 *   so a retry never sends a duplicate to a device that already received it.
 */
class DeliverAnnouncementPush
{
    public const DONE = 'done';

    public const RETRY = 'retry';

    public const MAX_ATTEMPTS = 3;

    /** @var list<int> Seconds before retry 1, 2, ... */
    public const RETRY_DELAYS = [60, 300, 900];

    public const CLAIM_TIMEOUT_MINUTES = 10;

    public const BODY_LIMIT = 240;

    public function __construct(private readonly PushGateway $push) {}

    /** @return self::DONE|self::RETRY */
    public function handle(string $deliveryId): string
    {
        $delivery = $this->claim($deliveryId);
        if ($delivery === null) {
            return self::DONE;
        }

        $announcement = Announcement::query()->with('mosque')->find($delivery->announcement_id);
        if ($announcement === null || ! $announcement->isVisible() || ! $announcement->mosque->statusEnum()->isPubliclyVisible()) {
            $this->finish($delivery, DeliveryStatus::Failed, 'announcement_unavailable');

            return self::DONE;
        }

        $tokens = DeviceToken::query()->active()->where('user_profile_id', $delivery->user_profile_id)->get();
        if ($tokens->isEmpty()) {
            $this->finish($delivery, DeliveryStatus::Failed, 'no_active_device');

            return self::DONE;
        }

        $message = $this->message($announcement);
        $messageId = null;
        $transient = null;
        $lastReason = null;

        foreach ($tokens as $token) {
            $result = $this->push->send($token->token, $message);

            match ($result->outcome) {
                PushOutcome::Sent => $messageId ??= $result->messageId,
                PushOutcome::InvalidToken => $this->revoke($token),
                PushOutcome::Transient => $transient = $result->reason,
                PushOutcome::Rejected => null,
            };
            $lastReason = $result->reason ?? $lastReason;
        }

        if ($messageId !== null) {
            $this->finish($delivery, DeliveryStatus::Sent, null, $messageId);

            return self::DONE;
        }

        if ($transient !== null && $delivery->attempts < self::MAX_ATTEMPTS) {
            $this->release($delivery, $transient);

            return self::RETRY;
        }

        $this->finish($delivery, DeliveryStatus::Failed, $transient ?? $lastReason ?? 'not_delivered');

        return self::DONE;
    }

    /** Marks a still-queued delivery as failed (used when the job itself fails). */
    public function markFailed(string $deliveryId, string $reason): void
    {
        NotificationDelivery::query()
            ->whereKey($deliveryId)
            ->where('status', DeliveryStatus::Queued->value)
            ->update(['status' => DeliveryStatus::Failed->value, 'failure_reason' => $reason, 'claimed_at' => null, 'updated_at' => now()]);
    }

    private function claim(string $deliveryId): ?NotificationDelivery
    {
        return DB::transaction(function () use ($deliveryId): ?NotificationDelivery {
            $delivery = NotificationDelivery::query()->lockForUpdate()->find($deliveryId);
            if ($delivery === null || $delivery->status !== DeliveryStatus::Queued->value) {
                return null;
            }
            if ($delivery->claimed_at !== null && $delivery->claimed_at > now()->subMinutes(self::CLAIM_TIMEOUT_MINUTES)) {
                return null;
            }

            $delivery->claimed_at = now();
            $delivery->attempts += 1;
            $delivery->save();

            return $delivery;
        });
    }

    private function release(NotificationDelivery $delivery, string $reason): void
    {
        $delivery->claimed_at = null;
        $delivery->failure_reason = Str::limit($reason, 120, '');
        $delivery->save();
    }

    private function finish(NotificationDelivery $delivery, DeliveryStatus $status, ?string $reason, ?string $messageId = null): void
    {
        $delivery->status = $status->value;
        $delivery->claimed_at = null;
        $delivery->failure_reason = $reason === null ? null : Str::limit($reason, 120, '');
        $delivery->provider_message_id = $messageId;
        $delivery->sent_at = $status === DeliveryStatus::Sent ? now() : null;
        $delivery->save();
    }

    private function revoke(DeviceToken $token): void
    {
        $token->revoked_at = now();
        $token->save();
    }

    private function message(Announcement $announcement): PushMessage
    {
        return new PushMessage(
            title: Str::limit($announcement->mosque->name.' · '.$announcement->title, 200),
            body: Str::limit(trim(preg_replace('/\s+/u', ' ', $announcement->body) ?? ''), self::BODY_LIMIT),
            data: [
                'type' => 'announcement',
                'announcement_id' => (string) $announcement->getKey(),
                'mosque_slug' => (string) $announcement->mosque->slug,
            ],
        );
    }
}
