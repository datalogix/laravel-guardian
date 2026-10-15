<?php

namespace Datalogix\Guardian\Exceptions;

class SignedInRequirementException extends GuardianException
{
    public static function unknownPosition(string $fortressId, string $requirement, string $position): static
    {
        return new static("The signed-in requirement [{$requirement}] of the fortress [{$fortressId}] cannot be placed next to [{$position}]: there is no such requirement.");
    }
}
