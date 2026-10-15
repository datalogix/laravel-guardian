<?php

namespace Datalogix\Guardian\Enums\Concerns;

use Closure;

/**
 * `unique()` of an identifier: compares the normalized value with the column of the users table.
 */
trait ChecksUniqueIdentifier
{
    public function unique(string $modelClass, ?string $column = null): Closure
    {
        $column ??= $this->value;

        return function (string $attribute, mixed $value, Closure $fail) use ($modelClass, $column) {
            // Anything else is refused by the "string" rule.
            if (is_string($value) && $modelClass::query()->where($column, $this->normalize($value))->exists()) {
                $fail('validation.unique')->translate();
            }
        };
    }
}
