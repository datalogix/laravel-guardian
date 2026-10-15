<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Features\PasswordConfirmationFeature;
use Datalogix\Guardian\Http\Middleware\RequirePassword;
use Illuminate\Support\Facades\Session;

trait HasPasswordConfirmation
{
    protected string|Closure|null $passwordConfirmationMiddlewareName = null;

    public function getPasswordConfirmationFeature(): PasswordConfirmationFeature
    {
        return $this->getFeature(PasswordConfirmationFeature::class);
    }

    public function passwordConfirmation(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        BackedEnum|string|null $layout = null,
        string|Closure|null $middlewareName = null,
    ): static {
        $this->getPasswordConfirmationFeature()->configure(
            $routeAction,
            $routeSlug,
            $routeName,
            $response,
            $maxAttempts,
            $layout,
        );

        $this->passwordConfirmationMiddlewareName = $middlewareName ?? $this->passwordConfirmationMiddlewareName ?? RequirePassword::class;

        return $this;
    }

    public function getPasswordConfirmationMiddlewareName(): ?string
    {
        return value($this->passwordConfirmationMiddlewareName);
    }

    public function getPasswordConfirmationMiddleware(): ?string
    {
        if (! $this->getPasswordConfirmationFeature()->hasFeature()) {
            return null;
        }

        $name = $this->getPasswordConfirmationMiddlewareName();

        // Laravel's middleware, or one like it, takes the route of the page instead of the fortress.
        $parameter = $this->isGuardianRequirePassword($name)
            ? $this->getId()
            : $this->generateRouteName($this->getPasswordConfirmationFeature()->getRouteName());

        return "{$name}:{$parameter}";
    }

    /**
     * Also under an alias of the application, or extended.
     */
    protected function isGuardianRequirePassword(string $name): bool
    {
        $class = app('router')->getMiddleware()[$name] ?? $name;

        return is_a($class, RequirePassword::class, true);
    }

    /**
     * Also kept where Laravel's `password.confirm` middleware reads it, for the routes of the application,
     * but only for the default guard: that key is shared by every guard, and another fortress would pass it.
     */
    public function markPasswordConfirmed(?int $at = null, string $via = 'password'): void
    {
        $at ??= time();

        if ($this->getGuard() === config('auth.defaults.guard')) {
            Session::put('auth.password_confirmed_at', $at);
        }

        Session::put($this->passwordConfirmedSessionKey(), $at);
        Session::put($this->passwordConfirmedSessionKey().'_via', $via);
    }

    /**
     * Per guard: confirming the password of one user does not confirm it for another fortress.
     */
    public function passwordWasRecentlyConfirmed(?int $timeout = null): bool
    {
        $confirmedAt = Session::get($this->passwordConfirmedSessionKey());

        if (! is_numeric($confirmedAt)) {
            return false;
        }

        return ((int) $confirmedAt + ($timeout ?? (int) config('auth.password_timeout', 10800))) > time();
    }

    /**
     * How the recent confirmation was made: `password`, or the way of a plugin given to `markPasswordConfirmed(via: ...)`.
     */
    public function passwordConfirmedVia(): ?string
    {
        return $this->passwordWasRecentlyConfirmed() ? Session::get($this->passwordConfirmedSessionKey().'_via', 'password') : null;
    }

    protected function passwordConfirmedSessionKey(): string
    {
        return 'guardian_password_confirmed_at_'.$this->getGuard();
    }

    public function passwordConfirmationUrl(): ?string
    {
        return $this->getPasswordConfirmationFeature()->getUrl();
    }
}
