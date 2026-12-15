<?php

namespace Datalogix\Guardian\Support\Security;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Bcrypt hashes only the first 72 bytes: what follows would not be checked on logging in.
 */
class HashablePassword implements ValidationRule
{
    public const BCRYPT_MAX_BYTES = 72;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (strlen((string) $value) > static::BCRYPT_MAX_BYTES) {
            $fail(__('The password must not be greater than :max bytes.', ['max' => static::BCRYPT_MAX_BYTES]));
        }
    }
}
