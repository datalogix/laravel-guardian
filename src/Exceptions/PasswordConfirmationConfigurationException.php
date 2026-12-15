<?php

namespace Datalogix\Guardian\Exceptions;

class PasswordConfirmationConfigurationException extends ConfigurationException
{
    public static function missing(string $fortressId, string $requiredBy): self
    {
        return new self(
            "The fortress [{$fortressId}] turns on [{$requiredBy}], which asks for the password to be confirmed first, "
            .'without `passwordConfirmation()`: its users could never use it.'
        );
    }

    public static function sharedConfirmationOnAnotherGuard(string $fortressId, string $guardName, string $middlewareName): self
    {
        return new self(
            "The fortress [{$fortressId}], whose guard [{$guardName}] is not the default one, asks for the password with [{$middlewareName}], "
            .'which reads the confirmation every guard of the session shares: one confirmed on another guard would pass it. '
            .'Leave out `passwordConfirmation(middlewareName: ...)` to use Guardian\'s middleware, which keeps it per guard.'
        );
    }
}
