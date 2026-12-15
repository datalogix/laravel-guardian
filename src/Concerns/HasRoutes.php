<?php

namespace Datalogix\Guardian\Concerns;

use Closure;

/**
 * The routes of the fortress: its own and those of the logged-in pages, registered with those of its features by
 * `FortressRouteRegistrar`.
 */
trait HasRoutes
{
    /**
     * @var array<string, Closure>
     */
    protected array $routes = [];

    /**
     * @var array<string, Closure>
     */
    protected array $authenticatedRoutes = [];

    /**
     * Under the path, middleware and route name prefix of the fortress. The callback runs while the routes of the
     * fortress are kept apart, to check them for duplicates: `route()` and `Route::has()` see only those.
     *
     * @param  Closure(static): mixed  $callback
     */
    public function routes(string $name, Closure $callback): static
    {
        $this->routes[$name] = $callback;

        return $this;
    }

    public function withoutRoutes(string $name): static
    {
        unset($this->routes[$name]);

        return $this;
    }

    /**
     * Like `routes()`, with the middleware of the logged-in pages (`getAuthenticatedMiddleware()`).
     *
     * @param  Closure(static): mixed  $callback
     */
    public function authenticatedRoutes(string $name, Closure $callback): static
    {
        $this->authenticatedRoutes[$name] = $callback;

        return $this;
    }

    public function withoutAuthenticatedRoutes(string $name): static
    {
        unset($this->authenticatedRoutes[$name]);

        return $this;
    }

    /**
     * @return array<string, Closure>
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * @return array<string, Closure>
     */
    public function getAuthenticatedRoutes(): array
    {
        return $this->authenticatedRoutes;
    }
}
