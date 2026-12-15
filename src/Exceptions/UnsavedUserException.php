<?php

namespace Datalogix\Guardian\Exceptions;

class UnsavedUserException extends GuardianException
{
    public static function cannotBeForgotten(string $class): self
    {
        return new self("Only a saved user can be forgotten: [{$class}] has no key.");
    }
}
