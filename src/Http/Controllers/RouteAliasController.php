<?php

namespace Datalogix\Guardian\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Another path of a page, like `/sign-in` for `/login`, redirecting to it with the query: the page keeps one URL, so
 * what checks its route, like `routeIs()`, sees only the page's. 307 keeps the method, so a form posting to the alias,
 * like a logout, reaches its route as a post.
 */
class RouteAliasController
{
    public function __invoke(Request $request): RedirectResponse
    {
        // Named `{route name of the page}.alias.{n}`: the page's route gives the URL, on the domain of this request.
        $url = route(Str::beforeLast($request->route()->getName(), '.alias.'), $request->route()->parametersWithoutNulls());

        if ($query = $request->getQueryString()) {
            $url .= '?'.$query;
        }

        return redirect()->to($url, 307);
    }
}
