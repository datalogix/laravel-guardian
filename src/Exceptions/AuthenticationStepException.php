<?php

namespace Datalogix\Guardian\Exceptions;

class AuthenticationStepException extends GuardianException
{
    public static function unknown(string $fortressId, string $step): static
    {
        return new static("The fortress [{$fortressId}] has no authentication step [{$step}].");
    }

    public static function unknownPosition(string $fortressId, string $step, string $position): static
    {
        return new static("The authentication step [{$step}] of the fortress [{$fortressId}] cannot be placed next to [{$position}]: there is no such step.");
    }
}
