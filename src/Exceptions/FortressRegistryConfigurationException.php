<?php

namespace Datalogix\Guardian\Exceptions;

class FortressRegistryConfigurationException extends ConfigurationException
{
    public static function noneRegistered(): self
    {
        return new self('No fortress has been registered: register one with `Guardian::registerFortress()`.');
    }

    public static function noDefault(): self
    {
        return new self('No fortress is the default: give one the [default] id, or call `default()` on it.');
    }

    /**
     * @param  array<int, string>  $ids
     */
    public static function multipleDefaults(array $ids): self
    {
        $list = self::listOf($ids);

        return new self("The fortresses {$list} are all the default: only one may be. Call `default(false)` on the others.");
    }

    public static function registeredTooLate(string $fortressId): self
    {
        return new self(
            "The fortress [{$fortressId}] was registered after Guardian booted: it would have no routes and go unchecked. "
            .'Register it in the `boot()` of a service provider.'
        );
    }

    public static function routeCollision(string $fortressId, string $otherFortressId, string $route): self
    {
        return new self(
            "The fortresses [{$fortressId}] and [{$otherFortressId}] both register [{$route}]. "
            .'The last one would silently take the page of the other: give one of them its own `path()` or `domain()`.'
        );
    }

    /**
     * @param  array<int, string>  $registered
     */
    public static function unknown(string $id, array $registered): self
    {
        $ids = $registered === [] ? 'none' : self::listOf($registered);

        return new self("No fortress with the id [{$id}] has been registered. Registered: {$ids}.");
    }

    public static function duplicate(string $id): self
    {
        return new self("A fortress with the id [{$id}] has already been registered.");
    }
}
