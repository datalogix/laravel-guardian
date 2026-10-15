<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Features\LoginFeature;

trait HasLogin
{
    /**
     * Where to sign in without the login page, in order: the first one that gives a URL wins.
     *
     * @var array<string, Closure(static): ?string>|null
     */
    protected ?array $fallbackSignInUrls = null;

    protected int|false $loginMaxAttemptsPerAccount = false;

    public function getLoginFeature(): LoginFeature
    {
        return $this->getFeature(LoginFeature::class);
    }

    /**
     * `maxAttempts` limits the attempts per minute of each IP address on each login, and ten times as
     * many from each IP address whatever the login. `maxAttemptsPerAccount` limits the failed
     * ones on an account within an hour, from every IP address: then signing in with its password
     * pauses until the hour ends, and the user gets the `loginFailures` security alert. Off by
     * default, as anyone could pause it: signing in with a link or a provider still works.
     */
    public function login(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        BackedEnum|string|null $layout = null,
        int|false|null $maxAttemptsPerAccount = null,
    ): static {
        if ($maxAttemptsPerAccount !== null) {
            $this->loginMaxAttemptsPerAccount = $maxAttemptsPerAccount !== false && $maxAttemptsPerAccount > 0 ? $maxAttemptsPerAccount : false;
        }

        $this->getLoginFeature()->configure(
            $routeAction,
            $routeSlug,
            $routeName,
            $response,
            $maxAttempts,
            $layout,
        );

        return $this;
    }

    public function getLoginMaxAttemptsPerAccount(): int|false
    {
        return $this->loginMaxAttemptsPerAccount;
    }

    public function loginUrl(): ?string
    {
        return $this->getLoginFeature()->getUrl();
    }

    /**
     * @return array<string, Closure(static): ?string>
     */
    protected function coreFallbackSignInUrls(): array
    {
        return [];
    }

    /**
     * A page where users sign in when the fortress has no login page, like one signing in by a link.
     *
     * @param  Closure(static): ?string  $url
     */
    public function fallbackSignInUrl(string $name, Closure $url): static
    {
        $this->fallbackSignInUrls ??= $this->coreFallbackSignInUrls();
        $this->fallbackSignInUrls[$name] = $url;

        return $this;
    }

    /**
     * Where users sign in: the login page, or else the first page of `fallbackSignInUrl()`.
     */
    public function signInUrl(): ?string
    {
        if ($url = $this->loginUrl()) {
            return $url;
        }

        foreach ($this->fallbackSignInUrls ??= $this->coreFallbackSignInUrls() as $fallback) {
            if ($url = $fallback($this)) {
                return $url;
            }
        }

        return null;
    }
}
