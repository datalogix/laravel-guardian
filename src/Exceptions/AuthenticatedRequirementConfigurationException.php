<?php

namespace Datalogix\Guardian\Exceptions;

class AuthenticatedRequirementConfigurationException extends ConfigurationException
{
    public static function unknownPosition(string $fortressId, string $requirement, string $position): self
    {
        return new self("The authenticated requirement [{$requirement}] of the fortress [{$fortressId}] cannot be placed next to [{$position}]: there is no such requirement.");
    }
}
