<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Represents an HTTP 409 state or stale-revision conflict in domain operations.
 */
class DomainConflictException extends RuntimeException
{
    public function __construct(string $message = 'The resource state conflicts with the requested operation.')
    {
        parent::__construct($message, 409);
    }
}
