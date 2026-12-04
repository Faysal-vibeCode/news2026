<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

/**
 * Shared password complexity and Bcrypt byte-limit validation rules.
 */
final class PasswordRules
{
    public const BCRYPT_MAX_BYTES = 72;

    /**
     * Strong password rules for administrative authentication updates and provisioning.
     *
     * @return list<mixed>
     */
    public static function adminPassword(bool $confirmed = true): array
    {
        $rules = [
            'required',
            'string',
            Password::defaults(),
            self::maxBytesRule(self::BCRYPT_MAX_BYTES),
        ];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }

    /**
     * Enforce Bcrypt's 72-byte ceiling so passwords are never silently truncated.
     */
    public static function maxBytesRule(int $maxBytes = self::BCRYPT_MAX_BYTES): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($maxBytes): void {
            if (is_string($value) && strlen($value) > $maxBytes) {
                $fail("The {$attribute} must not exceed {$maxBytes} bytes.");
            }
        };
    }
}
