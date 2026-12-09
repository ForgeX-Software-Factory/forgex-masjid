<?php

namespace App\Modules\Notifications\Domain;

enum PushOutcome: string
{
    /** Accepted by the provider. */
    case Sent = 'sent';

    /** The token is no longer valid; it must be revoked and never retried. */
    case InvalidToken = 'invalid_token';

    /** Temporary provider or network failure; the delivery may be retried. */
    case Transient = 'transient';

    /** Permanently refused for another reason (configuration, payload). */
    case Rejected = 'rejected';
}
