<?php

namespace App\Exceptions;

class AiOperationException extends \RuntimeException
{
    public function __construct(public readonly string $category, public readonly ?int $responseStatus = null)
    {
        parent::__construct('AI operation could not complete: '.$category.'. Review the configuration or generation history.');
    }
}
