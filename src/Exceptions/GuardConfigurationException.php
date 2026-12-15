<?php

namespace Datalogix\Guardian\Exceptions;

class GuardConfigurationException extends ConfigurationException
{
    public static function noUserProvider(string $fortressId, string $guardName, string $guardClass): self
    {
        return new self("The fortress [{$fortressId}] uses the guard [{$guardName}] ([{$guardClass}]), which has no user provider: use a guard with `getProvider()`, like one of the `session` driver.");
    }

    public static function unknown(string $fortressId, string $guardName): self
    {
        return new self("The fortress [{$fortressId}] uses the guard [{$guardName}], which is not defined in `auth.guards`.");
    }

    public static function notStateful(string $fortressId, string $guardName, string $guardClass): self
    {
        return new self("The fortress [{$fortressId}] logs users in with the guard [{$guardName}] ([{$guardClass}]), which does not keep them in the session: use a guard of the `session` driver.");
    }

    public static function sessionsOfAnotherGuard(string $fortressId, string $guardName, string $requestGuardName): self
    {
        return new self(
            "The route checks the sessions of the fortress [{$fortressId}], whose guard is [{$guardName}], but authenticates with [{$requestGuardName}]: "
            ."use `auth:{$guardName}` before it, or the fortress of that guard."
        );
    }

    public static function nameTooLong(string $fortressId, string $guardName, int $max): self
    {
        return new self("The guard name [{$guardName}] of the fortress [{$fortressId}] exceeds the maximum length of {$max} characters: the plugins keep it in `auth_guard` columns of that size.");
    }

    public static function providerWithoutModel(string $fortressId, string $guardName, string $providerClass): self
    {
        return new self("The fortress [{$fortressId}] uses the guard [{$guardName}], whose user provider [{$providerClass}] has no `getModel()`: use one of the `eloquent` driver.");
    }
}
