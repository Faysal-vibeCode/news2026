<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Base application controller providing request correlation lookup.
 */
abstract class Controller
{
    protected function requestId(Request $request): ?string
    {
        $value = $request->attributes->get('correlation_id');

        return is_string($value) ? $value : null;
    }
}
