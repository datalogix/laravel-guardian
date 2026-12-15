<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Exceptions\MiddlewareConfigurationException;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Http\Middleware\Authenticate;
use Datalogix\Guardian\Http\Middleware\AuthenticateSession;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Datalogix\Guardian\Support\Registries\OrderedItems;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

trait HasMiddleware
{
    /**
     * @var list<string>
     */
    protected array $middleware = [];

    /**
     * @var OrderedItems<string|Closure|null>
     */
    protected OrderedItems $authenticatedMiddleware;

    /**
     * @var list<string>
     */
    protected array $excludedMiddleware = [];

    /**
     * @var list<string>
     */
    protected array $persistentMiddleware = [];

    protected function initializeHasMiddleware(): void
    {
        $this->authenticatedMiddleware = new OrderedItems(
            $this->coreAuthenticatedMiddleware(),
            fn (string $name, string $position): MiddlewareConfigurationException => MiddlewareConfigurationException::unknownPosition($this->idForMessages(), $name, $position),
        );
    }

    /**
     * Whatever else is added, the logged-in pages are kept from guests unless these are removed.
     * `authenticated-requirements` holds the place of the logged-in requirements, whose middleware depends on the page.
     *
     * @return array<string, string|Closure|null>
     */
    protected function coreAuthenticatedMiddleware(): array
    {
        return [
            'authenticate' => Authenticate::class,
            'authenticate-session' => AuthenticateSession::class,
            'authenticated-requirements' => null,
        ];
    }

    /**
     * @param  list<string>  $middleware
     *
     * @throws FrameworkConfigurationException When `$isPersistent` and the fortress is already registered.
     */
    public function middleware(array $middleware, bool $isPersistent = false): static
    {
        // First, as it throws before changing anything: the fortress outlives the request, and must not be left half
        // changed.
        if ($isPersistent) {
            $this->persistentMiddleware($middleware);
        }

        $this->middleware = [
            ...$this->middleware,
            ...$middleware,
        ];

        return $this;
    }

    /**
     * A middleware of the logged-in pages and the routes of `authenticatedRoutes()`, last unless `before` or `after`
     * places it: `before: 'authenticated-requirements'` runs it before the logged-in requirements, and on the exempt
     * pages, like confirming the password, which don't get those after them. One of the same name takes the place of
     * the first. A closure is called with the fortress when the routes are registered, and may return null to add none,
     * so a plugin adds one only while an option of its own is on.
     *
     * @param  string|(Closure(static): (string|array<int, string>|null))  $middleware
     *
     * @throws MiddlewareConfigurationException When named `authenticated-requirements`, placed next to a middleware
     *                                          the fortress never had, or persistent and a closure.
     * @throws FrameworkConfigurationException When `$isPersistent` and the fortress is already registered.
     */
    public function authenticatedMiddleware(string $name, string|Closure $middleware, ?string $before = null, ?string $after = null, bool $isPersistent = false): static
    {
        $this->ensureNotRequirementsMiddleware($name);

        if ($isPersistent) {
            if ($middleware instanceof Closure) {
                throw MiddlewareConfigurationException::persistentClosure($this->idForMessages(), $name);
            }

            $this->ensurePersistentMiddlewareCanBeAdded();
        }

        $this->authenticatedMiddleware->place($name, $middleware, $before, $after);

        if ($isPersistent) {
            $this->persistentMiddleware([$middleware]);
        }

        return $this;
    }

    /**
     * Like `authenticate` or `authenticate-session`, which leave the logged-in pages open to guests or keep sessions
     * logged out elsewhere going.
     *
     * @throws MiddlewareConfigurationException When `authenticated-requirements`.
     */
    public function withoutAuthenticatedMiddleware(string $name): static
    {
        $this->ensureNotRequirementsMiddleware($name);

        $this->authenticatedMiddleware->remove($name);

        return $this;
    }

    protected function ensureNotRequirementsMiddleware(string $name): void
    {
        if ($name === 'authenticated-requirements') {
            throw MiddlewareConfigurationException::requirementsReserved($this->idForMessages());
        }
    }

    /**
     * Without "web" the pages lose their session and CSRF protection.
     *
     * @param  list<string>  $middleware
     */
    public function withoutMiddleware(array $middleware): static
    {
        $this->excludedMiddleware = [
            ...$this->excludedMiddleware,
            ...$middleware,
        ];

        return $this;
    }

    /**
     * Livewire takes them when the fortress is registered: added later, they would be ignored.
     *
     * @param  list<string>  $middleware
     *
     * @throws FrameworkConfigurationException When the fortress is already registered.
     */
    public function persistentMiddleware(array $middleware): static
    {
        $this->ensurePersistentMiddlewareCanBeAdded();

        $this->persistentMiddleware = [
            ...$this->persistentMiddleware,
            ...$middleware,
        ];

        return $this;
    }

    protected function ensurePersistentMiddlewareCanBeAdded(): void
    {
        if (FortressRegistry::isRegistered($this)) {
            throw FrameworkConfigurationException::persistentMiddlewareTooLate($this->idForMessages());
        }
    }

    /**
     * For the application's own logged-in routes: sessions logged out elsewhere, or by a session check, end there
     * too.
     */
    public function getAuthenticateSessionMiddleware(): string
    {
        return AuthenticateSession::class.":{$this->getId()}";
    }

    /**
     * @return list<string>
     */
    public function getMiddleware(): array
    {
        $middleware = array_diff(
            [...(array) config('guardian.middleware'), ...$this->middleware],
            $this->excludedMiddleware,
        );

        return array_values(array_unique([
            SetUpFortress::class.":{$this->getId()}",
            ...$middleware,
        ]));
    }

    /**
     * The middleware of a logged-in page: logged in, and every requirement met but those of `$allowing`, like a page to
     * change an e-mail that cannot be verified, with what the application and the plugins add, in their order. They
     * name the fortress, so a route of the application takes them alone, whichever fortress it is.
     *
     * @param  list<string>  $allowing
     * @return list<string>
     */
    public function getAuthenticatedMiddleware(array $allowing = []): array
    {
        return $this->resolveAuthenticatedMiddleware($this->authenticatedMiddleware->all(), $allowing);
    }

    /**
     * Those placed before the logged-in requirements, like `Authenticate`: for a route that checks none, like the link
     * of an e-mail.
     *
     * @return list<string>
     */
    public function getAuthenticatedMiddlewareBeforeRequirements(): array
    {
        $items = $this->authenticatedMiddleware->all();

        return $this->resolveAuthenticatedMiddleware(array_slice($items, 0, (int) array_search('authenticated-requirements', array_keys($items), true), true));
    }

    /**
     * @param  array<string, string|Closure|null>  $items
     * @param  list<string>  $allowing
     * @return list<string>
     */
    protected function resolveAuthenticatedMiddleware(array $items, array $allowing = []): array
    {
        $middleware = [];

        foreach ($items as $name => $item) {
            if ($name === 'authenticated-requirements') {
                $middleware[] = $this->getAuthenticatedRequirementsMiddleware($allowing);

                continue;
            }

            foreach (array_diff(array_filter(Arr::wrap(value($item, $this))), $this->excludedMiddleware) as $entry) {
                // Given the fortress after the exclusions, which name them by class: on a route of the application they
                // check this fortress, not the default one.
                $middleware[] = in_array($entry, [Authenticate::class, AuthenticateSession::class], true) ? "{$entry}:{$this->getId()}" : $entry;
            }
        }

        return array_values(array_unique($middleware));
    }

    /**
     * @return list<string>
     */
    public function getPersistentMiddleware(): array
    {
        $router = app('router');

        // Livewire compares them with the route's middleware once resolved: a class name, without parameters, and a
        // group as the middleware it holds.
        return array_values(array_unique($this->resolvePersistentMiddleware(
            $this->persistentMiddleware,
            $router->getMiddleware(),
            $router->getMiddlewareGroups(),
        )));
    }

    /**
     * @param  array<array-key, mixed>  $middleware
     * @param  array<string, mixed>  $aliases
     * @param  array<string, array<array-key, mixed>>  $groups
     * @return list<string>
     */
    protected function resolvePersistentMiddleware(array $middleware, array $aliases, array $groups): array
    {
        $resolved = [];

        foreach ($middleware as $entry) {
            $name = Str::before((string) $entry, ':');

            if (isset($groups[$name])) {
                array_push($resolved, ...$this->resolvePersistentMiddleware($groups[$name], $aliases, $groups));

                continue;
            }

            $resolved[] = (string) ($aliases[$name] ?? $name);
        }

        return $resolved;
    }
}
