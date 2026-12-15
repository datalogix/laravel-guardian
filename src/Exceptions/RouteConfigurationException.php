<?php

namespace Datalogix\Guardian\Exceptions;

class RouteConfigurationException extends ConfigurationException
{
    public static function duplicateRoute(string $fortressId, string $route): self
    {
        return new self(
            "The fortress [{$fortressId}] registers [{$route}] twice. "
            .'The last one would silently take the page of the other: give one of them its own `routeSlug:`.'
        );
    }

    public static function takenByApplication(string $fortressId, string $route): self
    {
        return new self(
            "The fortress [{$fortressId}] registers [{$route}], which a route of the application already has. "
            .'The fortress would silently take its page: give the fortress its own `path()` or `domain()`, or move the route of the application.'
        );
    }

    public static function nameTakenByApplication(string $fortressId, string $name): self
    {
        return new self(
            "The fortress [{$fortressId}] names a route [{$name}], which a route of the application already has. "
            .'Its links would silently lead to the route of the application: rename the route of the application.'
        );
    }

    public static function duplicateName(string $fortressId, string $name): self
    {
        return new self(
            "The fortress [{$fortressId}] names two routes [{$name}]. "
            .'Its URL would silently lead to the last one: give one of them its own `routeName:`.'
        );
    }

    public static function invalidDomain(string $fortressId, string $domain): self
    {
        return new self("The fortress [{$fortressId}] has the domain [{$domain}]: give only the host, like `app.test`, without a scheme, a port, a path or parameters, as the routes are matched against the host alone.");
    }

    public static function duplicateDomain(string $fortressId, string $domain): self
    {
        return new self("The fortress [{$fortressId}] has the domain [{$domain}] twice: give each domain once.");
    }
}
