<?php

namespace App\Modules\Notifications\Domain;

final readonly class PushResult
{
    private function __construct(
        public PushOutcome $outcome,
        public ?string $messageId = null,
        public ?string $reason = null,
    ) {}

    public static function sent(string $messageId): self
    {
        return new self(PushOutcome::Sent, $messageId);
    }

    public static function invalidToken(string $reason): self
    {
        return new self(PushOutcome::InvalidToken, null, $reason);
    }

    public static function transient(string $reason): self
    {
        return new self(PushOutcome::Transient, null, $reason);
    }

    public static function rejected(string $reason): self
    {
        return new self(PushOutcome::Rejected, null, $reason);
    }
}
