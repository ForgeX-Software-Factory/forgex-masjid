<?php

namespace App\Modules\Notifications\Domain;

final readonly class PushMessage
{
    /**
     * @param  array<string, string>  $data  Small routing payload for the app (ids, never personal data).
     */
    public function __construct(
        public string $title,
        public string $body,
        public array $data = [],
    ) {}
}
