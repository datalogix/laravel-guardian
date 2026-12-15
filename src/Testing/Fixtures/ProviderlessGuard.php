<?php

namespace Datalogix\Guardian\Testing\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Facades\Hash;

/**
 * A guard without getProvider() holding a logged-in user, which checks the credentials itself.
 */
class ProviderlessGuard implements Guard
{
    /**
     * @var array<int, array<string, mixed>>
     */
    public array $validated = [];

    public function __construct(protected ?Authenticatable $user = null) {}

    public function check(): bool
    {
        return $this->user instanceof Authenticatable;
    }

    public function guest(): bool
    {
        return ! $this->user instanceof Authenticatable;
    }

    public function user(): ?Authenticatable
    {
        return $this->user;
    }

    public function id(): int|string|null
    {
        return $this->user?->getAuthIdentifier();
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validate(array $credentials = []): bool
    {
        $this->validated[] = $credentials;

        return $this->user instanceof Authenticatable
            && ($credentials['email'] ?? null) === data_get($this->user, 'email')
            && Hash::check((string) ($credentials['password'] ?? ''), $this->user->getAuthPassword());
    }

    public function hasUser(): bool
    {
        return $this->user instanceof Authenticatable;
    }

    public function setUser(Authenticatable $user): static
    {
        $this->user = $user;

        return $this;
    }
}
