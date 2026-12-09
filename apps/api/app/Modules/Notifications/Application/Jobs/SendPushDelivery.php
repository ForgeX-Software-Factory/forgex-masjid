<?php

namespace App\Modules\Notifications\Application\Jobs;

use App\Modules\Notifications\Application\DeliverAnnouncementPush;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/** Sends one person's notification. Retries transient provider failures with backoff. */
class SendPushDelivery implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** Upper bound only: DeliverAnnouncementPush stops after MAX_ATTEMPTS sends. */
    public int $tries = 5;

    public function __construct(public readonly string $deliveryId) {}

    public function handle(DeliverAnnouncementPush $deliver): void
    {
        if ($deliver->handle($this->deliveryId) === DeliverAnnouncementPush::RETRY) {
            $this->release(DeliverAnnouncementPush::RETRY_DELAYS[min($this->attempts(), count(DeliverAnnouncementPush::RETRY_DELAYS)) - 1]);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(DeliverAnnouncementPush::class)->markFailed($this->deliveryId, 'unexpected_error');
    }
}
