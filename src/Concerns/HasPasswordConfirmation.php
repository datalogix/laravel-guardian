<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Exceptions\PasswordConfirmationConfigurationException;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Features\ConfirmPasswordFeature;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Http\Middleware\RequirePassword;
use Datalogix\Guardian\Support\Routing\Redirector;
use Illuminate\Support\Facades\Session;

/**
 * @phpstan-import-type FeatureResponse from Feature
 */
trait HasPasswordConfirmation
{
    protected string $passwordConfirmationMiddlewareName = RequirePassword::class;

    public function getConfirmPasswordFeature(): ConfirmPasswordFeature
    {
        return $this->getFeature(ConfirmPasswordFeature::class);
    }

    /**
     * `$middlewareName` is the middleware of `getPasswordConfirmationMiddleware()`: Guardian's `RequirePassword` by
     * default; another one, like Laravel's `password.confirm`, only on a fortress of the default guard (checked when
     * the fortresses are validated).
     *
     * @param  string|Closure|array<int, string>|false|null  $routeAction
     * @param  FeatureResponse  $response
     * @param  list<string>|null  $aliases
     */
    public function passwordConfirmation(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        BackedEnum|string|null $layout = null,
        ?string $middlewareName = null,
        ?array $aliases = null,
    ): static {
        $this->getConfirmPasswordFeature()->configure(
            $routeAction,
            $routeSlug,
            $routeName,
            $response,
            $maxAttempts,
            $layout,
            $aliases,
        );

        $this->passwordConfirmationMiddlewareName = $middlewareName ?? $this->passwordConfirmationMiddlewareName;

        return $this;
    }

    /**
     * For a plugin's `validate()`: `$requiredBy` asks for the password to be confirmed first, so the fortress
     * needs the page.
     *
     * @throws PasswordConfirmationConfigurationException When the fortress has no password confirmation page.
     */
    public function ensurePasswordConfirmation(string $requiredBy): void
    {
        if (! $this->getConfirmPasswordFeature()->isEnabled()) {
            throw PasswordConfirmationConfigurationException::missing($this->idForMessages(), $requiredBy);
        }
    }

    /**
     * The name of the middleware that guards routes behind the password confirmation of the fortress.
     */
    public function getPasswordConfirmationMiddlewareName(): string
    {
        return $this->passwordConfirmationMiddlewareName;
    }

    public function getPasswordConfirmationMiddleware(): ?string
    {
        if (! $this->getConfirmPasswordFeature()->isEnabled()) {
            return null;
        }

        $name = $this->passwordConfirmationMiddlewareName;

        // Laravel's middleware, or one like it, takes the route of the page instead of the fortress.
        $parameter = RequirePassword::matches($name)
            ? $this->getId()
            : $this->generateRouteName($this->getConfirmPasswordFeature()->getRouteName());

        return "{$name}:{$parameter}";
    }

    /**
     * Also kept where Laravel's `password.confirm` middleware reads it, for the routes of the application, but only
     * for the default guard: that key is shared by every guard, and another fortress would pass it. A fortress of
     * another guard can't use that middleware (the validation refuses it).
     *
     * @param  int|null  $at  A Unix timestamp; now by default.
     * @param  string  $method  How it was confirmed, like `passkey`: what `passwordConfirmationMethod()` gives.
     */
    public function markPasswordConfirmed(?int $at = null, string $method = 'password'): void
    {
        $at ??= time();

        if ($this->getGuard() === config('auth.defaults.guard')) {
            Session::put('auth.password_confirmed_at', $at);
        }

        Session::put($this->passwordConfirmationSessionKey(), [
            'at' => $at,
            'method' => $method,
            // Another user logged in to the same session, by a link or a provider, does not inherit it.
            'user' => $this->confirmingUserKey(),
        ]);
    }

    /**
     * Per guard and user: confirming the password of one user confirms it neither for a fortress of another guard,
     * nor for another user logged in to the same session.
     *
     * @param  int|null  $timeoutSeconds  `auth.password_timeout` by default.
     */
    public function passwordWasRecentlyConfirmed(?int $timeoutSeconds = null): bool
    {
        $confirmation = Session::get($this->passwordConfirmationSessionKey());
        $user = $this->confirmingUserKey();

        // A guest has no password to have confirmed, even with one marked while nobody was logged in.
        if ($user === null || ! is_array($confirmation) || ! is_numeric($confirmation['at'] ?? null) || ($confirmation['user'] ?? null) !== $user) {
            return false;
        }

        return ((int) $confirmation['at'] + ($timeoutSeconds ?? (int) config('auth.password_timeout', 10800))) > time();
    }

    /**
     * How the recent confirmation was made: `password`, or the way of a plugin given to
     * `markPasswordConfirmed(method: ...)`.
     */
    public function passwordConfirmationMethod(): ?string
    {
        return $this->passwordWasRecentlyConfirmed() ? (Session::get($this->passwordConfirmationSessionKey())['method'] ?? 'password') : null;
    }

    protected function passwordConfirmationSessionKey(): string
    {
        return "guardian.guard.{$this->getGuard()}.password-confirmation";
    }

    protected function confirmingUserKey(): ?string
    {
        $id = $this->auth()->id();

        return $id === null ? null : (string) $id;
    }

    public function getConfirmPasswordUrl(): ?string
    {
        return $this->getConfirmPasswordFeature()->getUrl();
    }

    /**
     * For an action that refused with a `PasswordConfirmationException`: sends users to confirm and back to
     * `$intendedUrl`, or rethrows it without the page, so its message shows instead.
     *
     * @throws PasswordConfirmationException When the fortress has no password confirmation page: `$exception` itself.
     */
    public function redirectToPasswordConfirmation(PasswordConfirmationException $exception, string $intendedUrl): mixed
    {
        $url = $this->getConfirmPasswordUrl() ?? throw $exception;

        Session::put('url.intended', $intendedUrl);

        return Redirector::redirect($url);
    }
}
