<?php

namespace App\Support;

class ContentFingerprint
{
    public static function hash(mixed $value): string
    {
        $normalize = function ($node) use (&$normalize) {
            if (! is_array($node)) {
                return $node;
            }
            if (! array_is_list($node)) {
                ksort($node);
            }

            return array_map($normalize, $node);
        };

        return hash('sha256', json_encode($normalize($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }
}
