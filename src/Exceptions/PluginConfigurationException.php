<?php

namespace Datalogix\Guardian\Exceptions;

class PluginConfigurationException extends ConfigurationException
{
    public static function duplicate(string $fortressId, string $pluginId): self
    {
        return new self("The fortress [{$fortressId}] already has a plugin with the id [{$pluginId}]: add each plugin once.");
    }

    public static function sharedAcrossFortresses(string $fortressId, string $otherFortressId, string $pluginId): self
    {
        return new self(
            "The fortresses [{$fortressId}] and [{$otherFortressId}] were given the same instance of the plugin [{$pluginId}]. "
            .'Make one per fortress: a plugin keeps the fortress it was added to.'
        );
    }

    public static function positionalArguments(string $plugin): self
    {
        return new self("The options of [{$plugin}] go by name, like `make(trial: true)`: positional arguments would be ignored.");
    }

    /**
     * @param  array<int, string>  $options
     */
    public static function unknownOptions(string $plugin, array $options): self
    {
        $names = implode(', ', $options);

        return new self("[{$plugin}] takes no option [{$names}]: neither its constructor nor its `configure()` has it.");
    }

    public static function unknown(string $fortressId, string $plugin): self
    {
        return new self("The fortress [{$fortressId}] has no plugin [{$plugin}]. Add it with `plugin()`.");
    }
}
