<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * A controller of the application with a closure among its middleware, as only a controller can give a route.
 */
class ClosureMiddlewareController implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware(fn (Request $request, Closure $next) => $next($request))];
    }

    public function __invoke(): string
    {
        return 'dashboard';
    }
}
