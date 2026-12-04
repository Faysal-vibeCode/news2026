<?php

namespace App\Services\Advertising\Reporting;

use RuntimeException;

final class ReportingFailure extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly int $retrySeconds = 0)
    {
        parent::__construct('AdSense reporting operation failed.');
    }
}
