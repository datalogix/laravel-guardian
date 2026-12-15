<?php

namespace Datalogix\Guardian\Enums\Concerns;

/**
 * The defaults of an account event type, leaving `describe()`: a method the contract gains later comes with one here.
 */
trait HasAccountEventDefaults
{
    public function isFailure(): bool
    {
        return false;
    }

    public function isKeptByDefault(): bool
    {
        return true;
    }
}
