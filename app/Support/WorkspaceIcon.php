<?php

namespace App\Support;

final class WorkspaceIcon
{
    public static function parse(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if (preg_match('~^<i\s+class=(["\'])([^"\']+)\1\s*>\s*</i>$~iD', $value, $matches)) {
            $value = trim($matches[2]);
        }

        if (! preg_match('/^(fa-solid|fa-regular|fa-brands) (fa-[a-z0-9-]{1,50})$/D', $value, $classes)) {
            return null;
        }

        return $classes[1].' '.$classes[2];
    }
}
