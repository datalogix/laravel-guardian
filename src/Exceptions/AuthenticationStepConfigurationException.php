<?php

namespace Datalogix\Guardian\Exceptions;

class AuthenticationStepConfigurationException extends ConfigurationException
{
    public static function unknown(string $fortressId, string $step): self
    {
        return new self("The fortress [{$fortressId}] has no authentication step [{$step}].");
    }

    public static function invalidTimeout(string $fortressId, int $seconds): self
    {
        return new self("The authentication step timeout of the fortress [{$fortressId}] is [{$seconds}]: give `authenticationStepTimeoutSeconds()` at least 1 second, or `false` for no limit.");
    }

    public static function unknownPosition(string $fortressId, string $step, string $position): self
    {
        return new self("The authentication step [{$step}] of the fortress [{$fortressId}] cannot be placed next to [{$position}]: there is no such step.");
    }

    public static function sharedAcrossFortresses(string $fortressId, string $otherFortressId, string $step): self
    {
        return new self("The fortresses [{$fortressId}] and [{$otherFortressId}] were given the same instance of the authentication step [{$step}]. Make one per fortress: a step keeps the fortress it was made with.");
    }

    public static function sharedInstance(string $fortressId, string $step, string $otherStep): self
    {
        return new self("The authentication steps [{$step}] and [{$otherStep}] of the fortress [{$fortressId}] are the same instance: give each name its own, or a class that is not a singleton.");
    }

    public static function stepsNotShared(string $fortressId, string $otherFortressId, string $guardName): self
    {
        return new self(
            "The fortresses [{$fortressId}] and [{$otherFortressId}] share the guard [{$guardName}] but not their authentication steps: "
            .'a user logged in to one is logged in to the other, without its steps. Give them the same steps, or each its own `guard()`.'
        );
    }
}
