<?php

namespace Datalogix\Guardian\Features;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Exceptions\FeatureConfigurationException;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Controllers\RouteAliasController;
use Datalogix\Guardian\Http\Middleware\ThrottleRequests;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * @phpstan-type FeatureResponse class-string<Responsable>|(Closure(): (class-string<Responsable>|Responsable))|null
 */
abstract class Feature
{
    protected bool $configured = false;

    /**
     * @var string|Closure|array<int, string>|false|null
     */
    protected string|Closure|array|false|null $routeAction = null;

    protected ?string $routeSlug = null;

    protected ?string $routeName = null;

    /**
     * @var class-string<Responsable>|(Closure(): (class-string<Responsable>|Responsable))|null
     */
    protected string|Closure|null $response = null;

    protected int|false|null $maxAttempts = null;

    /**
     * Other paths that redirect to the page, like `/sign-in` for `/login`.
     *
     * @var list<string>
     */
    protected array $routeAliases = [];

    public function __construct(protected Fortress $fortress) {}

    /**
     * Called by `replaceFeature()`: the replacement extends the feature replaced, so it keeps what was set on this one.
     * What was not chosen is null, so the replacement keeps its own defaults.
     */
    public function copyConfigurationTo(Feature $replacement): Feature
    {
        // Only what the replacement has: a feature replaced again by a class of another branch skips the properties
        // of the first replacement.
        foreach (get_object_vars($this) as $property => $value) {
            if (property_exists($replacement, $property)) {
                $replacement->{$property} = $value;
            }
        }

        return $replacement;
    }

    /**
     * Turns the feature on, which stays off until this is called: an option left out keeps its value, so a page
     * turned off with `routeAction: false` stays off until given a route action.
     *
     * @param  string|Closure|array<int, string>|false|null  $routeAction
     * @param  FeatureResponse  $response
     * @param  list<string>|null  $aliases
     */
    public function configure(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        BackedEnum|string|null $layout = null,
        ?array $aliases = null,
    ): static {
        // What is not chosen stays null, for the getters to fall back on the defaults of the class.
        $this->routeAction = $routeAction ?? $this->routeAction;
        $this->routeSlug = $routeSlug ?? $this->routeSlug;
        $this->routeName = $routeName ?? $this->routeName;
        $this->response = $response ?? $this->response;
        $this->maxAttempts = $this->normalizeMaxAttempts($maxAttempts) ?? $this->maxAttempts;
        $this->configured = true;

        if ($aliases !== null) {
            // Laravel drops the slashes at both ends of a path: `login/` is the path of the page.
            $this->routeAliases = array_values(array_unique(array_map(fn (string $alias): string => '/'.trim(trim($alias), '/'), $aliases)));
        }

        if ($layout) {
            $this->fortress->layoutForPage($this->page(), $layout);
        }

        return $this;
    }

    /**
     * The class of the front-end of the fortress showing `$page`.
     *
     * @throws FrameworkConfigurationException When the package of the front-end is missing, or it has no such page.
     */
    protected function resolvePageAction(string $page): string
    {
        return $this->fortress->getFrameworkAdapter()->pageAction($page);
    }

    /**
     * `null` until `configure()` turns the feature on, `false` once turned off. The default is resolved here, not in
     * `configure()`, so the front-end can still change after a preset enabled the feature.
     *
     * @return string|Closure|array<int, string>|false|null
     */
    public function getRouteAction(): string|Closure|array|false|null
    {
        if ($this->configured && $this->routeAction === null) {
            return $this->defaultRouteAction();
        }

        return $this->routeAction;
    }

    public function getPage(): string
    {
        return $this->page();
    }

    public function getRouteSlug(): string
    {
        return Str::start($this->routeSlug ?? $this->defaultRouteSlug(), '/');
    }

    public function getRouteName(): string
    {
        return $this->routeName ?? $this->defaultRouteName();
    }

    /**
     * The `Responsable` class, or what the closure given as `response` returns: a class or an instance. `''` for a
     * page without a form, which never responds.
     *
     * @return class-string<Responsable>|''|Responsable
     */
    public function getResponse(): string|Responsable
    {
        return value($this->response ?? $this->defaultResponse());
    }

    /**
     * Built through the container with the parameters, unless the closure of `response` already made it.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function makeResponse(array $parameters = []): Responsable
    {
        $response = $this->getResponse();

        return $response instanceof Responsable ? $response : app($response, $parameters);
    }

    public function getMaxAttempts(): int|false
    {
        return $this->maxAttempts ?? $this->defaultMaxAttempts();
    }

    /**
     * A page of a logged-in user, like those of the account: it gets the layout of `authenticatedLayout()`.
     */
    public function usesAuthenticatedLayout(): bool
    {
        return false;
    }

    public function isEnabled(): bool
    {
        $routeAction = $this->getRouteAction();

        return $routeAction !== false && filled($routeAction);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function getUrl(array $parameters = []): ?string
    {
        return $this->isEnabled()
            ? $this->fortress->route($this->getRouteName(), $parameters)
            : null;
    }

    /**
     * The URL of the page to send by e-mail, on the same root as `signedRoute()` (see `Fortress::emailRoute()`).
     *
     * @param  array<string, mixed>  $parameters
     */
    public function getEmailUrl(array $parameters = []): ?string
    {
        return $this->isEnabled()
            ? $this->fortress->emailRoute($this->getRouteName(), $parameters)
            : null;
    }

    public function getEndpointName(string $endpoint): string
    {
        return $this->getRouteName().'.'.$endpoint;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function getEndpointUrl(string $endpoint, array $parameters = []): string
    {
        return $this->fortress->route($this->getEndpointName($endpoint), $parameters);
    }

    /**
     * Registers the routes of the feature, only while it is on: once per domain of the fortress, inside its group,
     * which gives them its path, domain, middleware and route name prefix.
     */
    abstract public function registerRoutes(): void;

    /**
     * Called by `FortressRouteRegistrar`, with the routes of the fortress; a feature implements `registerRoutes()`.
     *
     * @throws FeatureConfigurationException When an alias is the path of the page itself.
     */
    public function registerRoutesIfEnabled(): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $this->registerRoutes();

        foreach ($this->routeAliases as $index => $alias) {
            // Registered with the page, Laravel would put the alias in its place unseen: a loop of redirects.
            if (trim($alias, '/') === trim($this->getRouteSlug(), '/')) {
                throw FeatureConfigurationException::aliasIsSlug($this->fortress->getId(), $this->page(), $alias);
            }

            Route::match($this->aliasMethods(), $alias, RouteAliasController::class)
                ->name($this->getRouteName().'.alias.'.$index);
        }
    }

    /**
     * Those of a page a link opens: a feature whose route takes posts, like logging out, takes them on its aliases too.
     *
     * @return list<string>
     */
    protected function aliasMethods(): array
    {
        return ['GET', 'HEAD'];
    }

    /**
     * @param  array<int, ?string>|string  $middleware
     */
    protected function registerRoute(string $method, string $path, array|string $middleware = []): RouteInstance
    {
        return Route::{$method}($path, $this->getRouteAction())
            ->middleware(array_filter(Arr::wrap($middleware)))
            ->name($this->getRouteName());
    }

    /**
     * @param  array<int, ?string>|string  $middleware
     */
    protected function registerPageRoute(string $path, array|string $middleware = []): void
    {
        $pageRoute = $this->registerRoute('get', $path, $middleware);

        $this->fortress->getFrameworkAdapter()->registerPageRoutes($this, $pageRoute, $middleware);
    }

    /**
     * The rate limit of a route of the feature, at `maxAttempts` requests a minute per IP (or per user once logged
     * in), on `guardian.cache_store`, or `null` without a limit. `$maxAttempts` gives a route a limit of its own,
     * like a link sent by e-mail, and `$endpoint` a counter apart from the page's. A form posts elsewhere (Livewire's
     * update route, or Inertia's endpoints, which drop it), so its action limits its attempts with `getMaxAttempts()`.
     */
    protected function throttleMiddleware(?int $maxAttempts = null, ?string $endpoint = null): ?string
    {
        $maxAttempts = $this->normalizeMaxAttempts($maxAttempts) ?? $this->getMaxAttempts();

        if ($maxAttempts === false) {
            return null;
        }

        // Prefixed: without it, every route throttled the same way counts the same requests of an IP. Laravel adds
        // only the user or the IP, so the routes of one feature share its counter unless `$endpoint` sets one apart.
        $prefix = implode(':', array_filter(['guardian', $this->fortress->getId(), $this->page(), $endpoint], fn (?string $part): bool => $part !== null && $part !== '')).':';

        return ThrottleRequests::class.":{$maxAttempts},1,{$prefix}";
    }

    protected function normalizeMaxAttempts(int|false|null $maxAttempts): int|false|null
    {
        // Like `false`: no limit, rather than one nobody could pass.
        return is_int($maxAttempts) && $maxAttempts < 1 ? false : $maxAttempts;
    }

    /**
     * The middleware of the pages `isRequirementExemptRoute()` lets through, like confirming the password: logged
     * in, and the requirements, which skip these routes by their name. It exempts no other page: a page of a plugin
     * a requirement lets in takes `getAuthenticatedMiddleware(allowing: [...])`.
     *
     * @return list<string>
     */
    protected function exemptPageMiddleware(): array
    {
        // Without the middleware placed after the requirements: unaware of the exempt pages, it could send the user back
        // to the page needing this one.
        return [...$this->fortress->getAuthenticatedMiddlewareBeforeRequirements(), $this->fortress->getAuthenticatedRequirementsMiddleware()];
    }

    /**
     * The page of the front-end of the fortress, read lazily.
     *
     * @return string|Closure|array<int, string>
     */
    protected function defaultRouteAction(): string|Closure|array
    {
        return $this->resolvePageAction($this->page());
    }

    abstract protected function defaultRouteSlug(): string;

    abstract protected function defaultRouteName(): string;

    /**
     * The class of the response the page returns once done, like `LoginResponse::class`, or `''` for a page without
     * a form.
     *
     * @return class-string<Responsable>|''
     */
    abstract protected function defaultResponse(): string;

    abstract protected function defaultMaxAttempts(): int|false;

    /**
     * The key of the page, like `login`: unique in the fortress, it finds the page of the front-end, its layout and
     * its slots.
     */
    abstract protected function page(): string;
}
