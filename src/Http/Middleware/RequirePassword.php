<?php

namespace Datalogix\Guardian\Http\Middleware;

use Closure;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel's `password.confirm`, per fortress: its key is shared by every guard the session is signed in to.
 */
class RequirePassword
{
    public function handle(Request $request, Closure $next, string $fortress, ?string $passwordTimeoutSeconds = null): Response
    {
        $fortress = Guardian::getFortress($fortress);

        if ($fortress->passwordWasRecentlyConfirmed($passwordTimeoutSeconds === null ? null : (int) $passwordTimeoutSeconds)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Password confirmation required.')], 423);
        }

        return Redirect::guest($fortress->passwordConfirmationUrl());
    }
}
