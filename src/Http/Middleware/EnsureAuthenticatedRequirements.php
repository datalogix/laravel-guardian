<?php

namespace Datalogix\Guardian\Http\Middleware;

use Closure;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * On every logged-in page: the first requirement the user has not met, like a password to change, sends them to its
 * page. Its own page, and the exempt pages its page may need, like confirming the password, are let through, so two
 * of them never send the user to each other. `$allowing` names requirements a page lets through too.
 */
class EnsureAuthenticatedRequirements
{
    /**
     * `$fortressId` picks the fortress, current for the rest of the request; without it, the current one, or else the
     * default. A JSON request gets a 403 rather than the redirect.
     */
    public function handle(Request $request, Closure $next, ?string $fortressId = null, string ...$allowing): Response
    {
        if ($fortressId === null) {
            return $this->ensureRequirementsAreMet($request, $next, Guardian::getCurrentOrDefaultFortress(), $allowing);
        }

        $fortress = Guardian::getFortress($fortressId);

        return Guardian::withCurrentFortress($fortress, fn (): Response => $this->ensureRequirementsAreMet($request, $next, $fortress, $allowing));
    }

    /**
     * @param  list<string>  $allowing
     */
    protected function ensureRequirementsAreMet(Request $request, Closure $next, Fortress $fortress, array $allowing): Response
    {
        $user = $fortress->user();

        if (! $user instanceof Authenticatable || $fortress->isRequirementExemptRoute($request->route())) {
            return $next($request);
        }

        $requirement = $fortress->findUnmetAuthenticatedRequirement($user, $allowing);

        if ($requirement === null || $this->isPageOf($request, $requirement['url'])) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403);
        }

        // A post keeps the page it came from, so the user goes back to the form once the requirement is met.
        $response = redirect()->guest($requirement['url']);

        return InertiaAdapter::adaptRedirect($response, $request);
    }

    /**
     * The page, or what it posts to, like the endpoints of an Inertia page: the routes named after the page's route.
     * Not the other pages under its path, like `/account/billing` for a requirement at `/account`.
     */
    protected function isPageOf(Request $request, string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        // The same path on another host, like a fortress of another domain, is another page.
        if (is_string($host) && strcasecmp($host, $request->getHost()) !== 0) {
            return false;
        }

        // With the base URL, like `url()` gives it, for an application under a folder of the host.
        $pagePath = '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');
        $requestPath = '/'.trim($request->getBaseUrl().$request->getPathInfo(), '/');

        if ($requestPath === $pagePath) {
            return true;
        }

        return $pagePath !== '/' && str_starts_with($requestPath, $pagePath.'/') && $this->isEndpointOf($request, $pagePath);
    }

    /**
     * Named after the route of the page, like `auth.login.submit` for `auth.login`. The page's route is matched against
     * its path rather than compared to it, as it may have parameters, like `account/password/{reason}`.
     */
    protected function isEndpointOf(Request $request, string $pagePath): bool
    {
        $name = (string) $request->route()?->getName();
        $page = Request::create($request->getSchemeAndHttpHost().$pagePath, server: $request->server->all());

        while (($dot = strrpos($name, '.')) !== false) {
            $name = substr($name, 0, $dot);

            if (Route::getRoutes()->getByName($name)?->matches($page, includingMethod: false) === true) {
                return true;
            }
        }

        return false;
    }
}
