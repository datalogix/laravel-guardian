<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Exceptions\LoginConfigurationException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Features\LoginFeature;
use Datalogix\Guardian\Support\Flow\LoginSettings;

/**
 * @phpstan-import-type FeatureResponse from Feature
 */
trait HasLogin
{
    /**
     * Where to log in without the login page, in order: the first one that gives a URL wins.
     *
     * @var array<string, Closure(static): ?string>
     */
    protected array $fallbackLoginUrls = [];

    protected int|false $loginMaxAttemptsPerAccount = false;

    protected int $loginAccountDecaySeconds = 3600;

    public function getLoginFeature(): LoginFeature
    {
        return $this->getFeature(LoginFeature::class);
    }

    /**
     * `maxAttempts` limits the attempts per minute of each IP address on each identifier, and ten times as many from
     * each IP address whatever the identifier. `maxAttemptsPerAccount` limits the failed ones on an account within
     * `accountDecaySeconds` (an hour by default), from every IP address: then logging in with its password pauses
     * until that time ends, and the `LoginPaused` security event is recorded, which a plugin may tell the user. Off by
     * default (`false`, or below 1), as anyone could pause it: logging in with a link or a provider still works.
     * Fortresses logging in the same users with the same guard share the pause, so those with a login page must give
     * the same `maxAttemptsPerAccount` and `accountDecaySeconds`.
     *
     * @param  string|Closure|array<int, string>|false|null  $routeAction
     * @param  FeatureResponse  $response
     * @param  list<string>|null  $aliases
     *
     * @throws LoginConfigurationException When `$accountDecaySeconds` is below 1.
     */
    public function login(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        BackedEnum|string|null $layout = null,
        int|false|null $maxAttemptsPerAccount = null,
        ?int $accountDecaySeconds = null,
        ?array $aliases = null,
    ): static {
        if ($accountDecaySeconds !== null && $accountDecaySeconds < 1) {
            throw LoginConfigurationException::invalidAccountDecay($this->idForMessages(), $accountDecaySeconds);
        }

        if ($maxAttemptsPerAccount !== null) {
            $this->loginMaxAttemptsPerAccount = $maxAttemptsPerAccount !== false && $maxAttemptsPerAccount > 0 ? $maxAttemptsPerAccount : false;
        }

        if ($accountDecaySeconds !== null) {
            $this->loginAccountDecaySeconds = $accountDecaySeconds;
        }

        $this->getLoginFeature()->configure(
            $routeAction,
            $routeSlug,
            $routeName,
            $response,
            $maxAttempts,
            $layout,
            $aliases,
        );

        return $this;
    }

    /**
     * What logging in reads of the fortress, for `Login`, `PostAuthenticationFlow` and `AccountLoginLimiter`.
     *
     * @return LoginSettings<static>
     */
    public function getLoginSettings(): LoginSettings
    {
        return new LoginSettings(
            passwordVerified: $this->passwordVerifiedHooks,
            beforeLogin: $this->beforeLoginHooks,
            context: $this->loginContext,
            details: $this->loginDetails,
            afterLogin: $this->afterLoginHooks,
            authenticationStepTimeoutSeconds: $this->authenticationStepTimeoutSeconds,
            maxAttemptsPerAccount: $this->loginMaxAttemptsPerAccount,
            accountDecaySeconds: $this->loginAccountDecaySeconds,
        );
    }

    /**
     * A page where users log in when the fortress has no login page, like one logging in by a link.
     *
     * @param  Closure(static): ?string  $url
     */
    public function fallbackLoginUrl(string $name, Closure $url): static
    {
        $this->fallbackLoginUrls[$name] = $url;

        return $this;
    }

    public function withoutFallbackLoginUrl(string $name): static
    {
        unset($this->fallbackLoginUrls[$name]);

        return $this;
    }

    /**
     * Whether users can log in to the fortress: with a password, by registering, or through a `fallbackLoginUrl()`.
     */
    public function logsUsersIn(): bool
    {
        return $this->getLoginFeature()->isEnabled()
            || $this->getRegisterFeature()->isEnabled()
            || $this->fallbackLoginUrls !== [];
    }

    /**
     * Where users log in: the login page, or else the first `fallbackLoginUrl()` that gives a URL.
     */
    public function getLoginUrl(): ?string
    {
        if ($url = $this->getLoginFeature()->getUrl()) {
            return $url;
        }

        foreach ($this->fallbackLoginUrls as $fallback) {
            if ($url = $fallback($this)) {
                return $url;
            }
        }

        return null;
    }

    /**
     * A fortress without the login may still log in another way; without any, home is all that is left.
     */
    public function getLoginOrHomeUrl(): string
    {
        return $this->getLoginUrl() ?? $this->getHomeUrl();
    }
}
