<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Exceptions\GuardConfigurationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Auth\UserProvider;

trait HasGuard
{
    protected string $guard = 'web';

    public function auth(): Guard|StatefulGuard
    {
        return auth()->guard($this->getGuard());
    }

    public function isAuthenticated(): bool
    {
        return $this->auth()->check();
    }

    public function user(): ?Authenticatable
    {
        return $this->auth()->user();
    }

    /**
     * Whether `$user` is the one logged in to the guard of the fortress, compared by type too: users of another guard,
     * like an admin changing a customer, can share an id.
     */
    public function isCurrentUser(Authenticatable $user): bool
    {
        $current = $this->user();

        return $current !== null
            && $current::class === $user::class
            && (string) $current->getAuthIdentifier() === (string) $user->getAuthIdentifier();
    }

    /**
     * `null` keeps the one set before.
     *
     * @throws GuardConfigurationException When the name is longer than `MAX_ID_LENGTH`.
     */
    public function guard(?string $guard): static
    {
        if ($guard === null) {
            return $this;
        }

        // The plugins keep it in `auth_guard` columns as long as the fortress id.
        if (strlen($guard) > static::MAX_ID_LENGTH) {
            throw GuardConfigurationException::nameTooLong($this->idForMessages(), $guard, static::MAX_ID_LENGTH);
        }

        $this->guard = $guard;

        return $this;
    }

    public function getGuard(): string
    {
        return $this->guard;
    }

    /**
     * @throws GuardConfigurationException When the guard has no user provider.
     */
    public function getUserProvider(): UserProvider
    {
        return $this->findUserProvider()
            ?? throw GuardConfigurationException::noUserProvider($this->idForMessages(), $this->getGuard(), $this->auth()::class);
    }

    /**
     * Null for a guard without one, like those of `Auth::viaRequest()`, which have the method but no provider.
     */
    public function findUserProvider(): ?UserProvider
    {
        $auth = $this->auth();
        $provider = method_exists($auth, 'getProvider') ? $auth->getProvider() : null;

        return $provider instanceof UserProvider ? $provider : null;
    }

    /**
     * @throws GuardConfigurationException When the guard has no user provider, or one without `getModel()`.
     */
    public function getUserModelClass(): string
    {
        $provider = $this->getUserProvider();

        if (! method_exists($provider, 'getModel')) {
            throw GuardConfigurationException::providerWithoutModel($this->idForMessages(), $this->getGuard(), $provider::class);
        }

        return $provider->getModel();
    }

    /**
     * Null for a guard without a provider, or a provider without a model.
     */
    public function findUserModelClass(): ?string
    {
        $provider = $this->findUserProvider();

        return $provider && method_exists($provider, 'getModel') ? $provider->getModel() : null;
    }
}
