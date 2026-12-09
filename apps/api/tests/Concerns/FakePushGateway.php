<?php

namespace Tests\Concerns;

use App\Modules\Notifications\Application\PushGateway;
use App\Modules\Notifications\Domain\PushMessage;
use App\Modules\Notifications\Domain\PushResult;

/** Records sends; returns queued results in order, then "sent". */
class FakePushGateway implements PushGateway
{
    /** @var list<PushResult> */
    public array $results = [];

    /** @var list<array{token: string, message: PushMessage}> */
    public array $sent = [];

    public function isConfigured(): bool
    {
        return true;
    }

    public function send(string $token, PushMessage $message): PushResult
    {
        $this->sent[] = ['token' => $token, 'message' => $message];

        return array_shift($this->results) ?? PushResult::sent('projects/test/messages/'.count($this->sent));
    }
}
