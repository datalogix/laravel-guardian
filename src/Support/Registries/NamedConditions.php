<?php

namespace Datalogix\Guardian\Support\Registries;

use Closure;

/**
 * Conditions kept by name, like those the core starts with and the plugins add: one of the same name replaces it where
 * it is, and any can be removed.
 */
class NamedConditions
{
    /**
     * @param  array<string, Closure>  $conditions
     */
    public function __construct(protected array $conditions = []) {}

    public function put(string $name, Closure $when): void
    {
        $this->conditions[$name] = $when;
    }

    public function remove(string $name): void
    {
        unset($this->conditions[$name]);
    }

    /**
     * The names of those true for the arguments.
     *
     * @return array<int, string>
     */
    public function passing(mixed ...$arguments): array
    {
        return array_keys(array_filter($this->conditions, fn (Closure $when): bool => (bool) $when(...$arguments)));
    }

    public function any(mixed ...$arguments): bool
    {
        foreach ($this->conditions as $when) {
            if ($when(...$arguments)) {
                return true;
            }
        }

        return false;
    }
}
