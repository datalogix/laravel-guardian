<?php

namespace Datalogix\Guardian\Exceptions;

class MiddlewareConfigurationException extends ConfigurationException
{
    public static function unknownPosition(string $fortressId, string $middleware, string $position): self
    {
        return new self("The authenticated middleware [{$middleware}] of the fortress [{$fortressId}] cannot be placed next to [{$position}]: there is no such middleware.");
    }

    public static function requirementsReserved(string $fortressId): self
    {
        return new self("The fortress [{$fortressId}] cannot replace or remove the authenticated middleware [authenticated-requirements]: remove a requirement with `withoutAuthenticatedRequirement()`.");
    }

    public static function persistentClosure(string $fortressId, string $middleware): self
    {
        return new self("The authenticated middleware [{$middleware}] of the fortress [{$fortressId}] is persistent but given as a closure: Livewire takes persistent middleware when the fortress is registered, so give its name.");
    }
}
