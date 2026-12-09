<?php

namespace App\Modules\Notifications\Application;

use App\Modules\Notifications\Domain\PushMessage;
use App\Modules\Notifications\Domain\PushResult;

/** Sends one push message to one device token. Implementations never throw for provider errors. */
interface PushGateway
{
    /** False when push credentials are not configured; campaigns are then skipped. */
    public function isConfigured(): bool;

    public function send(string $token, PushMessage $message): PushResult;
}
