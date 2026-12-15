<?php

namespace Datalogix\Guardian\Exceptions;

class LoginConfigurationException extends ConfigurationException
{
    public static function invalidAccountDecay(string $fortressId, int $seconds): self
    {
        return new self("The account decay of the fortress [{$fortressId}] is [{$seconds}]: give `accountDecaySeconds` in `login()` at least 1 second.");
    }

    public static function accountPauseNotShared(string $fortressId, string $otherFortressId): self
    {
        return new self(
            "The fortresses [{$fortressId}] and [{$otherFortressId}] log in the same users with the same guard, so they share the pause "
            .'of an account, but not its limit: give them the same `maxAttemptsPerAccount` and `accountDecaySeconds` in `login()`.'
        );
    }
}
