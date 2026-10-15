<?php

namespace Datalogix\Guardian\Exceptions;

class PluginException extends GuardianException
{
    public static function duplicate(string $id): static
    {
        return new static("A plugin with the ID [{$id}] has already been added to the fortress. Plugin IDs must be unique within a fortress.");
    }

    public static function notRegistered(string $fortressId, string $plugin): static
    {
        return new static("The fortress [{$fortressId}] has no plugin [{$plugin}]. Add it with `plugins()`.");
    }
}
