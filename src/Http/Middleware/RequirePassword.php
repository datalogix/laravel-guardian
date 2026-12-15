<?php

namespace Datalogix\Guardian\Http\Middleware;

use Closure;
use Datalogix\Guardian\Exceptions\PasswordConfirmationConfigurationException;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel's `password.confirm`, per fortress and user: Laravel's keeps one confirmation for every guard of the
 * session.
 */
class RequirePassword
{
    /**
     * Whether `$name` is this middleware, also under an alias of the application, or extended: unlike Laravel's
     * `password.confirm`, or one like it, which reads the confirmation every guard of the session shares.
     */
    public static function matches(string $name): bool
    {
        $class = app('router')->getMiddleware()[$name] ?? $name;

        return is_a($class, self::class, true);
    }

    /**
     * `$passwordTimeoutSeconds` replaces `auth.password_timeout` on the route. A JSON request gets a 423 rather than
     * the redirect.
     *
     * @throws PasswordConfirmationConfigurationException When the fortress has no password confirmation page.
     */
    public function handle(Request $request, Closure $next, string $fortressId, ?string $passwordTimeoutSeconds = null): Response
    {
        $fortress = Guardian::getFortress($fortressId);

        if ($fortress->passwordWasRecentlyConfirmed($passwordTimeoutSeconds === null ? null : (int) $passwordTimeoutSeconds)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Password confirmation required.')], 423);
        }

        // Without the page the user would be sent away for good, with no way to confirm.
        $url = $fortress->getConfirmPasswordUrl() ?? throw PasswordConfirmationConfigurationException::missing($fortress->getId(), static::class);

        return Redirect::guest($url);
    }
}
