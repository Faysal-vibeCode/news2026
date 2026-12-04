<?php

namespace App\Http\Requests\Concerns;

use App\Support\InputSanitizer;

/**
 * Shared FormRequest normalization helpers preserving valid Unicode characters.
 */
trait NormalizesInput
{
    protected function trimStringInput(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) ? InputSanitizer::trimNullable($value) : null;
    }
}
