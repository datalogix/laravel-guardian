<?php

namespace Datalogix\Guardian;

use Closure;
use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Exceptions\EnumRegistrationConfigurationException;
use Datalogix\Guardian\Support\Registries\EventTypes;
use Datalogix\Guardian\Support\Registries\Identifiers;
use Illuminate\Support\Facades\Facade;

/**
 * The fluent methods of the fortress, which return it, throw a FacadeConfigurationException: configure a fortress where it is
 * registered.
 *
 * @mixin GuardianManager
 * @mixin Fortress
 */
class Guardian extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'guardian';
    }

    /**
     * Account events of a plugin or of the application. Callable in the `register()` of a service provider: kept until
     * the registry is first used.
     *
     * @param  class-string<AccountEventType>  ...$enums
     *
     * @throws EnumRegistrationConfigurationException When a class is not such an enum backed by strings, or takes a value in use, once the registry is used.
     */
    public static function registerAccountEvents(string ...$enums): void
    {
        static::extendRegistry(EventTypes::class, fn (EventTypes $types): EventTypes => $types->addAccountEvents(...$enums));
    }

    /**
     * How the account event of a login tells the method of a plugin: `$describe` gets its details, like the `provider`,
     * and `$describeFailure` those of a failed one. Callable in the `register()` of a service provider.
     *
     * @param  Closure(array<string, mixed>): string  $describe
     * @param  (Closure(array<string, mixed>): string)|null  $describeFailure
     */
    public static function registerLoginMethod(string $method, Closure $describe, ?Closure $describeFailure = null): void
    {
        static::extendRegistry(EventTypes::class, fn (EventTypes $types): EventTypes => $types->addLoginMethod($method, $describe, $describeFailure));
    }

    /**
     * What users can log in with, besides the `Identifier` of Guardian: `identifierType('cpf')` finds them by value.
     * Callable in the `register()` of a service provider, as a fortress registered by another package may name one
     * before this one boots.
     *
     * @param  class-string<IdentifierType>  ...$enums
     *
     * @throws EnumRegistrationConfigurationException When a class is not such an enum backed by strings, or takes a value in use, once the registry is used.
     */
    public static function registerIdentifiers(string ...$enums): void
    {
        static::extendRegistry(Identifiers::class, fn (Identifiers $identifiers): Identifiers => $identifiers->add(...$enums));
    }

    /**
     * Without resolving the manager, which would take the default fortress of that moment, nor the registry, built
     * on its first use and on each one after it is forgotten. Once the application booted, applied at once, so a
     * wrong enum throws where it is registered.
     *
     * @template T of object
     *
     * @param  class-string<T>  $registry
     * @param  Closure(T): mixed  $callback
     */
    protected static function extendRegistry(string $registry, Closure $callback): void
    {
        $app = app();

        if ($app->resolved($registry) || $app->isBooted()) {
            $callback($app->make($registry));
        }

        $app->afterResolving($registry, $callback);
    }
}
