<?php

namespace Datalogix\Guardian\Exceptions;

class PasswordResetConfigurationException extends ConfigurationException
{
    public static function brokerOfAnotherProvider(string $fortressId, string $broker, string $guardName): self
    {
        return new self("The fortress [{$fortressId}] resets passwords with the broker [{$broker}], whose provider is not the one of its guard [{$guardName}]: give `passwordReset(passwordBroker: ...)` a broker of `auth.passwords` with that provider.");
    }

    public static function unknownBroker(string $fortressId, string $broker): self
    {
        return new self("The fortress [{$fortressId}] resets passwords with the broker [{$broker}], which is not defined in `auth.passwords`.");
    }
}
