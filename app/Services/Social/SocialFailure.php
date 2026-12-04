<?php

namespace App\Services\Social;

use RuntimeException;

final class SocialFailure extends RuntimeException
{
    public function __construct(
        string $category,
        public readonly ?int $httpStatus = null,
        public readonly ?int $retryAfter = null,
        public readonly bool $uncertain = false,
    ) {
        parent::__construct($category);
    }
}
