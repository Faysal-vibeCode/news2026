<?php

namespace App\Exceptions;

use RuntimeException;

class MediaStorageException extends RuntimeException
{
    public function __construct(public readonly string $category = 'SERVICE UNAVAILABLE')
    {
        parent::__construct('Media storage is unavailable. Existing content was preserved. Check storage configuration or retry the operation.');
    }
}
