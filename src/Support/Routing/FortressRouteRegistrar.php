<?php

namespace Datalogix\Guardian\Support\Routing;

use Closure;
use Datalogix\Guardian\Exceptions\RouteConfigurationException;
use Datalogix\Guardian\Fortress;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

/**
 * Registers the routes of a fortress: its `routes()`, its `authenticatedRoutes()` and those of its features, failing
 * on any that takes the path or name of another.
 */
class FortressRouteRegistrar
{
    public function __construct(protected Fortress $fortress) {}

    /**
     * Called once for each domain, by the registry, in the group of the path, middleware and route name prefix.
     *
     * @return list<RouteInstance> The routes registered, for the registry to claim them.
     *
     * @throws RouteConfigurationException When a route or route name is registered twice, or one of the application.
     */
    public function register(): array
    {
        $taken = [];

        $application = Route::getRoutes();

        // Cached routes already hold those of the fortress.
        if (! $application instanceof RouteCollection) {
            return [];
        }

        $urlWasResolved = app()->resolved('url');

        // In a collection of their own while they are checked, so each check looks only at the routes of the fortress,
        // not at every route of the application: without route:cache this runs on every request.
        $this->swapRouterRoutes($own = new RouteCollection);

        try {
            foreach ($this->fortress->getRoutes() as $callback) {
                $this->registerRoutesWithoutDuplicates(fn () => $callback($this->fortress), $taken);
            }

            Route::middleware($this->fortress->getAuthenticatedMiddleware())->group(function () use (&$taken): void {
                foreach ($this->fortress->getAuthenticatedRoutes() as $callback) {
                    $this->registerRoutesWithoutDuplicates(fn () => $callback($this->fortress), $taken);
                }
            });

            foreach ($this->fortress->getFeatures() as $feature) {
                $this->registerRoutesWithoutDuplicates(fn () => $feature->registerRoutesIfEnabled(), $taken);
            }
        } finally {
            $this->swapRouterRoutes($application);

            // Made meanwhile, from the routes the router held then: those of the fortress alone.
            if (! $urlWasResolved && app()->resolved('url')) {
                app('url')->setRoutes($application);
            }
        }

        $routes = $own->getRoutes();

        $this->ensureRoutesAreFree($routes, $application);

        foreach ($routes as $route) {
            $application->add($route);
        }

        return $routes;
    }

    /**
     * Only the collection the router adds to. Not `Route::setRoutes()`: it visits every route of the application to put
     * it back, and rebinds `routes`, which points a URL generator already made at the routes of the fortress alone
     * meanwhile.
     */
    protected function swapRouterRoutes(RouteCollection $routes): void
    {
        $router = Route::getFacadeRoot();

        Closure::bind(fn (): RouteCollection => $this->routes = $routes, $router, $router::class)();
    }

    /**
     * Laravel would silently replace a route of the application by the one of the fortress, and drop its name; and a
     * name the application already gives leads to its route, as Laravel keeps the first. Those of another fortress are
     * left to the registry, which names both fortresses, and refreshes the names of the application before.
     *
     * @param  list<RouteInstance>  $routes
     */
    protected function ensureRoutesAreFree(array $routes, RouteCollection $application): void
    {
        $existing = $application->getRoutesByMethod();

        foreach ($routes as $route) {
            if (! FortressRoutes::belongsTo($route, $this->fortress->getId())) {
                continue;
            }

            $named = ($name = $route->getName()) !== null ? $application->getByName($name) : null;

            if ($named !== null && ! FortressRoutes::belongsToAnyFortress($named)) {
                throw RouteConfigurationException::nameTakenByApplication($this->fortress->getId(), $name);
            }

            foreach ($route->methods() as $method) {
                $other = $existing[$method][$route->getDomain().$route->uri()] ?? null;

                if ($other !== null && ! FortressRoutes::belongsToAnyFortress($other)) {
                    throw RouteConfigurationException::takenByApplication($this->fortress->getId(), "{$method} {$route->getDomain()}/".ltrim($route->uri(), '/'));
                }
            }
        }
    }

    /**
     * Laravel silently keeps the last of two identical routes: one registration taking the path or the name of another
     * of the fortress, like the slug of a plugin's page that is the one of a core page, fails instead. Two routes alike
     * within one registration go unseen, as Laravel replaces the first before they are looked at.
     *
     * @param  array<string, RouteInstance>  $taken  The route of each "METHOD domain/uri" and "name the.name".
     */
    protected function registerRoutesWithoutDuplicates(Closure $register, array &$taken): void
    {
        $before = Route::getRoutes()->getRoutesByMethod();

        $register();

        $after = Route::getRoutes()->getRoutesByMethod();

        // One no longer found at its path was replaced by a route of this registration.
        foreach ($taken as $key => $route) {
            [$method] = explode(' ', $key, 2);

            if ($method !== 'name' && ($after[$method][$route->getDomain().$route->uri()] ?? null) !== $route) {
                throw RouteConfigurationException::duplicateRoute($this->fortress->getId(), $key);
            }
        }

        $added = [];

        foreach ($after as $method => $routes) {
            foreach (array_diff_key($routes, $before[$method] ?? []) as $route) {
                // Always a route: getRoutesByMethod() is untyped, and the routes end up in $taken.
                if ($route instanceof RouteInstance) {
                    $added[spl_object_id($route)] = $route;
                }
            }
        }

        foreach ($added as $route) {
            if (! FortressRoutes::belongsTo($route, $this->fortress->getId())) {
                continue;
            }

            if (($name = $route->getName()) !== null) {
                if (isset($taken["name {$name}"])) {
                    throw RouteConfigurationException::duplicateName($this->fortress->getId(), $name);
                }

                $taken["name {$name}"] = $route;
            }

            foreach (FortressRoutes::conflictKeys($route) as $key) {
                $taken[$key] = $route;
            }
        }
    }
}
