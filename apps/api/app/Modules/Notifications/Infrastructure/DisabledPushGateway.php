<?php

namespace App\Modules\Notifications\Infrastructure;

use App\Modules\Notifications\Application\PushGateway;
use App\Modules\Notifications\Domain\PushMessage;
use App\Modules\Notifications\Domain\PushResult;

/** Used when FCM credentials are not configured (local development, CI). */
class DisabledPushGateway implements PushGateway
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function send(string $token, PushMessage $message): PushResult
    {
        return PushResult::rejected('push_not_configured');
    }
}
