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
use Datalogix\Guardian\Framework\Inertia\Controllers\ResetPasswordController;
use Datalogix\Guardian\Framework\Inertia\Controllers\SignUpController;
use Datalogix\Guardian\Framework\Inertia\Controllers\UpdatePasswordController;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;

class InertiaAdapter extends AbstractFrameworkAdapter
{
    public const DEFAULT_PREFIX = 'Guardian';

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

    protected function pages(): array
    {
        return [
            'login' => LoginController::class,
            'sign-up' => SignUpController::class,
            'forgot-password' => ForgotPasswordController::class,
            'reset-password' => ResetPasswordController::class,
            'update-password' => UpdatePasswordController::class,
            'confirm-password' => ConfirmPasswordController::class,
            'email-verification-prompt' => EmailVerificationPromptController::class,
        ];
    }

    /**
     * The name of a page under the prefix, when its key in studly case is not it, like `SSOChoice`.
     *
     * @var array<string, string>
     */
    protected static array $componentNames = [];

    /**
     * @param  array<string, string>  $names  Page key => component name under the prefix.
     */
    public static function nameComponents(array $names): void
    {
        static::$componentNames = [...static::$componentNames, ...$names];
    }

    public static function component(string $page, ?Fortress $fortress = null): string
    {
        $pages = $fortress?->getFrameworkOption('pages', []) ?? [];
        $prefix = $fortress?->getFrameworkOption('prefix') ?? self::DEFAULT_PREFIX;

        return $pages[$page] ?? rtrim($prefix, '/').'/'.(static::$componentNames[$page] ?? Str::studly($page));
    }

    public function validateFortress(Fortress $fortress): void
    {
        if ($fortress->hasLayouts()) {
            throw FrameworkConfigurationException::layoutsUnsupported($fortress->getId());
        }
    }

    public function registerPageRoutes(Feature $feature, array|string $middleware): void
    {
        $controller = $feature->getRouteAction();

        if (! is_string($controller) || ! is_subclass_of($controller, PageController::class)) {
            return;
        }

        $middleware = array_values(array_filter(Arr::wrap($middleware), fn ($name) => filled($name)));
        $throttles = array_values(array_filter($middleware, fn ($name) => is_string($name) && Str::startsWith($name, 'throttle:')));

        // A failed post redirects back to the page, so a throttle on the page would turn a few typos into a
        // bare 429. Neither is throttled, as Livewire's submits are not: the actions limit their own attempts.
        // The page is the route registered just before its endpoints.
        $page = Arr::last(Route::getRoutes()->getRoutes());

        if ($throttles !== [] && $page && Str::before($page->getActionName(), '@') === $controller) {
            $page->withoutMiddleware($throttles);
        }

        // "signed" protects the link that opens the page, not the endpoints it posts to.
        $middleware = array_values(array_filter(
            $middleware,
            fn ($name) => $name !== 'signed' && ! in_array($name, $throttles, true),
        ));

        foreach ($controller::endpoints() as $name => $endpoint) {
            [$method, $uri, $action] = $endpoint;

            Route::{$method}($feature->getRouteSlug().$uri, [$controller, $action])
                ->middleware($middleware)
                ->where($endpoint[3] ?? [])
                ->name($feature->getEndpointName($name));
        }
    }
}
