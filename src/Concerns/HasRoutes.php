<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

trait HasRoutes
{
    protected array $routes = [];

    protected array $authenticatedRoutes = [];

    /**
     * @var array<int, string|Closure>
     */
    protected array $authenticatedRouteMiddleware = [];

    protected string|Closure|null $homeUrl = null;

    protected array $domains = [];

    protected ?string $path = null;

    public function path(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    /**
     * For presets: what was chosen with path() wins, before or after them.
     */
    protected function pathUnlessChosen(string $path): static
    {
        $this->path ??= $path;

        return $this;
    }

    public function domain(?string $domain): static
    {
        $this->domains(filled($domain) ? [$domain] : []);

        return $this;
    }

    public function domains(array $domains): static
    {
        $this->domains = $domains;

        return $this;
    }

    public function homeUrl(string|Closure|null $url): static
    {
        $this->homeUrl = $url;

        return $this;
    }

    public function routes(Closure $callback): static
    {
        $this->routes[] = $callback;

        return $this;
    }

    public function authenticatedRoutes(Closure $callback): static
    {
        $this->authenticatedRoutes[] = $callback;

        return $this;
    }

    public function route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return route($this->generateRouteName($name), $parameters, $absolute);
    }

    public function generateRouteName(string $name = '', ?string $domain = null): string
    {
        $domain = $this->resolveDomainForRouteName($domain);

        if ($this->isDefault()) {
            return "{$domain}{$name}";
        }

        return "guardian.{$this->getId()}.{$domain}{$name}";
    }

    protected function resolveDomainForRouteName(?string $domain): string
    {
        if (count($this->domains) <= 1) {
            return '';
        }

        $domain ??= $this->routeGroupDomain();

        if (filled($domain)) {
            return "{$domain}.";
        }

        $resolvedDomain = Guardian::getCurrentDomain(Arr::first($this->domains));

        // From another host, like an admin's e-mailing a customer, the routes of the first domain.
        if (! in_array($resolvedDomain, $this->domains, true)) {
            $resolvedDomain = Arr::first($this->domains);
        }

        return "{$resolvedDomain}.";
    }

    /**
     * While the routes of one domain are registered, the names they point to, such as the prompt
     * of the `verified` middleware, are of that domain: under `route:cache` or Octane there is
     * no request, and on a request the host may be another of the domains.
     */
    protected function routeGroupDomain(): ?string
    {
        $router = app('router');

        if (! $router->hasGroupStack()) {
            return null;
        }

        $domain = Arr::last($router->getGroupStack())['domain'] ?? null;

        return in_array($domain, $this->domains, true) ? $domain : null;
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function getAuthenticatedRoutes(): array
    {
        return $this->authenticatedRoutes;
    }

    public function getHomeUrl(): ?string
    {
        return value($this->homeUrl) ?? $this->getUrl();
    }

    public function getDomains(): array
    {
        return $this->domains;
    }

    public function getPath(): string
    {
        return $this->path ?? '';
    }

    public function getUrl(): ?string
    {
        if (! $this->auth()->check() && $this->getLoginFeature()->hasFeature()) {
            return $this->getLoginFeature()->getUrl();
        }

        return url($this->getPath());
    }

    /**
     * Added after the core ones, to the signed-in pages and the routes of `authenticatedRoutes()`.
     * A closure is called with the fortress on registering the routes, and may return null to add none.
     *
     * @param  array<int, string|Closure>  $middleware
     */
    public function authenticatedRouteMiddleware(array $middleware): static
    {
        $this->authenticatedRouteMiddleware = [
            ...$this->authenticatedRouteMiddleware,
            ...$middleware,
        ];

        return $this;
    }

    /**
     * `emailVerified: false` for a page a user with an unverified e-mail may still reach, like changing it.
     */
    public function getAuthenticatedRouteMiddleware(bool $emailVerified = true): array
    {
        $added = Arr::flatten(array_map(fn (string|Closure $middleware) => value($middleware, $this), $this->authenticatedRouteMiddleware));

        return [
            ...$this->getAuthMiddleware(),
            ...array_filter([$emailVerified ? $this->getEmailVerifiedMiddleware() : null]),
            ...array_filter($added),
        ];
    }

    public function registerRoutes(): static
    {
        foreach ($this->getRoutes() as $callback) {
            $callback($this);
        }

        Route::middleware($this->getAuthenticatedRouteMiddleware())->group(function () {
            foreach ($this->getAuthenticatedRoutes() as $callback) {
                $callback($this);
            }
        });

        foreach ($this->getFeatures() as $feature) {
            $feature->registerRoutesIfEnabled();
        }

        return $this;
    }
}
