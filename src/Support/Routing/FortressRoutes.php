<?php

namespace Datalogix\Guardian\Support\Routing;

use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Illuminate\Routing\Route as RouteInstance;

/**
 * The routes registered for a fortress, told apart by the middleware every one of them gets.
 */
class FortressRoutes
{
    public static function belongsTo(RouteInstance $route, string $fortressId): bool
    {
        return in_array(SetUpFortress::class.':'.$fortressId, (array) $route->getAction('middleware'), true);
    }

    public static function belongsToAnyFortress(RouteInstance $route): bool
    {
        foreach ((array) $route->getAction('middleware') as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, SetUpFortress::class.':')) {
                return true;
            }
        }

        return false;
    }

    /**
     * What two routes must not share: "METHOD domain/uri", one for each method.
     *
     * @return list<string>
     */
    public static function conflictKeys(RouteInstance $route): array
    {
        return array_map(
            fn (string $method): string => "{$method} {$route->getDomain()}/".ltrim($route->uri(), '/'),
            $route->methods(),
        );
    }
}
