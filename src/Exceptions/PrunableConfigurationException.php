<?php

namespace Datalogix\Guardian\Exceptions;

class PrunableConfigurationException extends ConfigurationException
{
    public static function nameTaken(string $fortressId, string $otherFortressId, string $name): self
    {
        return new self("The fortresses [{$fortressId}] and [{$otherFortressId}] give the prunable [{$name}] different classes: `guardian:prune` runs one per name, so give them different names.");
    }

    public static function configuredDifferently(string $fortressId, string $otherFortressId, string $name): self
    {
        return new self("The fortresses [{$fortressId}] and [{$otherFortressId}] configure the prunable [{$name}] differently: `guardian:prune` runs one per name, so give them different names, or read the configuration of each fortress in `prune()`.");
    }
}
