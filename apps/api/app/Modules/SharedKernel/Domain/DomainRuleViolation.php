<?php

namespace App\Modules\SharedKernel\Domain;

use DomainException;

/**
 * A request was well-formed but conflicts with a business rule.
 * Rendered by the API as HTTP 409 with the stable error code.
 */
class DomainRuleViolation extends DomainException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
