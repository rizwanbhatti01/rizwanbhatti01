<?php

namespace App\Exceptions;

use RuntimeException;

/** Issuance blocked by a policy rule (e.g. missing verified address). Rendered as HTTP 422. */
class StatementBlocked extends RuntimeException
{
    public function __construct(string $message, public readonly string $reason = 'blocked')
    {
        parent::__construct($message);
    }
}
