<?php

namespace Datalogix\Guardian\Framework\Inertia;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\AbstractFrameworkAdapter;
use Datalogix\Guardian\Framework\Inertia\Controllers\ConfirmPasswordController;
use Datalogix\Guardian\Framework\Inertia\Controllers\EmailVerificationPromptController;
use Datalogix\Guardian\Framework\Inertia\Controllers\ForgotPasswordController;
use Datalogix\Guardian\Framework\Inertia\Controllers\LoginController;
use Datalogix\Guardian\Framework\Inertia\Controllers\PageController;
use Datalogix\Guardian\Framework\Inertia\Controllers\RegisterController;
use Datalogix\Guardian\Framework\Inertia\Controllers\ResetPasswordController;
use Datalogix\Guardian\Http\Middleware\ThrottleRequests as GuardianThrottleRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;

class InertiaAdapter extends AbstractFrameworkAdapter
{
    public const DEFAULT_FOLDER = 'Guardian';

    /**
     * The name of a page under the folder, when its key in studly case is not it, like `OAuthConnections` for
     * `oauth-connections`.
     *
     * @var array<string, string>
     */
    protected array $componentNames = [];

    public function framework(): Framework
    {
        return Framework::Inertia;
    }

    public function package(): string
    {
        return 'inertiajs/inertia-laravel';
    }

    protected function requiredClass(): string
    {
        return Inertia::class;
    }

    protected function bundledPages(): array
    {
        return [
            'login' => LoginController::class,
            'register' => RegisterController::class,
            'forgot-password' => ForgotPasswordController::class,
            'reset-password' => ResetPasswordController::class,
            'confirm-password' => ConfirmPasswordController::class,
            'email-verification-prompt' => EmailVerificationPromptController::class,
        ];
    }

    /**
     * Through `Guardian::registerPages(Framework::Inertia, [...], componentNames: [...])`.
     *
     * @param  array<string, string>  $names  Page key => component name under the folder.
     */
    public function addComponentNames(array $names): static
    {
        $this->componentNames = [...$this->componentNames, ...$names];

        return $this;
    }

    /**
     * The one the `pages` option of the fortress gives the page, else its name under the folder of the fortress.
     */
    public function componentFor(string $page, ?Fortress $fortress = null): string
    {
        $pages = $fortress?->getFrameworkOption('pages', []) ?? [];
        $folder = $fortress?->getFrameworkOption('folder') ?? self::DEFAULT_FOLDER;

        return $pages[$page] ?? rtrim($folder, '/').'/'.($this->componentNames[$page] ?? Str::studly($page));
    }

    public function validateFortress(Fortress $fortress): void
    {
        if ($fortress->hasLayouts()) {
            throw FrameworkConfigurationException::layoutsUnsupported($fortress->getId());
        }
    }

    public function registerPageRoutes(Feature $feature, RouteInstance $pageRoute, array|string $middleware): void
    {
        $controller = $feature->getRouteAction();

        if (! is_string($controller) || ! is_subclass_of($controller, PageController::class)) {
            return;
        }

        $middleware = array_values(array_filter(Arr::wrap($middleware), filled(...)));
        $throttles = array_values(array_filter($middleware, fn (string $name): bool => static::matchesMiddleware($name, ['throttle', ThrottleRequests::class, ThrottleRequestsWithRedis::class, GuardianThrottleRequests::class])));

        // A failed post redirects back to the page, so a throttle on the page would turn a few typos into a bare 429.
        // The page and its endpoints are not throttled, like Livewire's submits: the actions limit their own attempts.
        if ($throttles !== []) {
            $pageRoute->withoutMiddleware($throttles);
        }

        // "signed" protects the link that opens the page, not the endpoints it posts to.
        $middleware = array_values(array_filter(
            $middleware,
            fn (string $name): bool => ! static::matchesMiddleware($name, ['signed', ValidateSignature::class]) && ! in_array($name, $throttles, true),
        ));

        foreach ($controller::endpoints() as $name => $endpoint) {
            [$httpMethod, $uri, $controllerMethod] = $endpoint;

            Route::{$httpMethod}($feature->getRouteSlug().$uri, [$controller, $controllerMethod])
                ->middleware($middleware)
                ->where($endpoint[3] ?? [])
                ->name($feature->getEndpointName($name));
        }
    }

    /**
     * By its alias or class, with or without parameters, like `signed:relative` or `ThrottleRequests::using('x')`.
     *
     * @param  array<int, string>  $names
     */
    protected static function matchesMiddleware(string $middleware, array $names): bool
    {
        return in_array(Str::before($middleware, ':'), $names, true);
    }

    public function redirect(string $url, bool $intended = false, bool $navigate = true): mixed
    {
        return static::adaptRedirect(parent::redirect($url, $intended, $navigate), request(), $navigate);
    }

    /**
     * Inertia follows a redirect inside its XHR, which can neither leave the origin nor reload the page: those go out
     * as `Inertia::location()`, a 409 with `X-Inertia-Location` that makes the browser visit the URL; so does
     * `$navigate: false`, like after a logout. Without inertia-laravel, or for a request not made by Inertia, it gives
     * `$response` back as is.
     */
    public static function adaptRedirect(mixed $response, Request $request, bool $navigate = true): mixed
    {
        if (! $response instanceof RedirectResponse || ! $request->header('X-Inertia') || ! class_exists(Inertia::class)) {
            return $response;
        }

        if ($navigate && static::isSameOrigin($response->getTargetUrl(), $request)) {
            return $response;
        }

        return Inertia::location($response->getTargetUrl());
    }

    /**
     * Scheme, host and port, as the browser compares them: the default port of the scheme when the URL has none.
     */
    protected static function isSameOrigin(string $url, Request $request): bool
    {
        $target = parse_url($url);

        if (! isset($target['host'])) {
            return true;
        }

        $scheme = strtolower($target['scheme'] ?? $request->getScheme());
        $port = $target['port'] ?? ($scheme === 'https' ? 443 : 80);

        return strcasecmp($scheme, $request->getScheme()) === 0
            && strcasecmp($target['host'], $request->getHost()) === 0
            && (int) $port === (int) $request->getPort();
    }
}
