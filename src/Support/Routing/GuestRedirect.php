<?php

namespace Datalogix\Guardian\Support\Routing;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\Authenticate as GuardianAuthenticate;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use ReflectionProperty;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

/**
 * Laravel sends guests to route('login'), which Guardian does not define: when it is missing, or the app gives no
 * destination, guests go where they log in to a fortress of the guard of the route (`getLoginUrl()`: its login page,
 * or else a `fallbackLoginUrl()`). A destination set by the app is kept.
 */
class GuestRedirect
{
    protected const REDIRECTING_CLASSES = [
        Authenticate::class,
        AuthenticateSession::class,
        AuthenticationException::class,
    ];

    public function __construct(
        protected mixed $previousCallback,
    ) {}

    /**
     * Laravel resets its default when the HTTP kernel is made, so this runs again then.
     */
    public static function wrap(): void
    {
        foreach (self::REDIRECTING_CLASSES as $class) {
            // The destination is a protected static property of the class.
            $previous = (new ReflectionProperty($class, 'redirectToCallback'))->getValue();

            if (! $previous instanceof self) {
                $class::redirectUsing(new self($previous));
            }
        }
    }

    public static function forget(): void
    {
        foreach (self::REDIRECTING_CLASSES as $class) {
            (new ReflectionProperty($class, 'redirectToCallback'))->setValue(null, null);
        }
    }

    /**
     * Without a destination from the application, Laravel would call route('login') itself, out of reach here.
     *
     * @throws RouteNotFoundException When neither the application nor the fortress gives guests a login URL.
     */
    public function __invoke(Request $request): ?string
    {
        try {
            $url = is_callable($this->previousCallback) ? call_user_func($this->previousCallback, $request) : null;
        } catch (RouteNotFoundException $exception) {
            return $this->resolveFortress($request)->getLoginUrl() ?? throw $exception;
        }

        return $url ?? $this->resolveFortress($request)->getLoginUrl();
    }

    /**
     * The fortress of a guard the route authenticates with, like `auth:admin` (the default guard for `auth`) or
     * Guardian's `Authenticate:{id}` (the guard of that fortress), the current one first: logging in to another would
     * not let the guest in, and would send them back here. Without one with a login URL, the current or default
     * fortress.
     */
    protected function resolveFortress(Request $request): Fortress
    {
        $guards = [];
        $route = $request->route();

        // Resolved by the router: aliases and groups become classes, so a group like `admin` or a subclass of
        // Authenticate counts too.
        foreach ($route === null ? [] : app('router')->gatherRouteMiddleware($route) as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }

            [$name, $parameters] = array_pad(explode(':', $middleware, 2), 2, null);

            // Guardian's takes the id of a fortress, and checks its guard.
            if (is_a($name, GuardianAuthenticate::class, true)) {
                $guards[] = ($parameters === null ? Guardian::getCurrentOrDefaultFortress() : Guardian::getFortress($parameters))->getGuard();

                continue;
            }

            if (is_a($name, Authenticate::class, true)) {
                array_push($guards, ...($parameters === null ? [config('auth.defaults.guard')] : explode(',', $parameters)));
            }
        }

        // Fortresses sharing a guard: the guest stays in the one they are in, like a page of `/app` behind `auth`.
        foreach ([Guardian::getCurrentFortress(), ...app(FortressRegistry::class)->all()] as $fortress) {
            if ($fortress instanceof Fortress && in_array($fortress->getGuard(), $guards, true) && $fortress->getLoginUrl() !== null) {
                return $fortress;
            }
        }

        return Guardian::getCurrentOrDefaultFortress();
    }
}
