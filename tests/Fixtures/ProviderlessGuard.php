<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Facades\Hash;

/**
 * A guard without getProvider() holding a signed-in user, which checks the credentials itself.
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
        return $this->user !== null;
    }

    public function guest(): bool
    {
        return $this->user === null;
    }

    public function user(): ?Authenticatable
    {
        return $this->user;
    }

    public function id(): int|string|null
    {
        return $this->user?->getAuthIdentifier();
    }

    public function validate(array $credentials = []): bool
    {
        $this->validated[] = $credentials;

        return $this->user !== null
            && ($credentials['email'] ?? null) === $this->user->email
            && Hash::check((string) ($credentials['password'] ?? ''), $this->user->getAuthPassword());
    }

    public function hasUser(): bool
    {
        return $this->user !== null;
    }

    public function setUser(Authenticatable $user): void
    {
        $this->user = $user;
    }
}
