<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Where the plugins take part in the passwords users choose and type.
 */
trait HasPasswordHooks
{
    /**
     * @var array<int, Closure(static): array<int, mixed>>|null
     */
    protected ?array $newPasswordRules = null;

    /**
     * @var array<int, Closure(Model, string, string): ?array<string, mixed>>|null
     */
    protected ?array $savingPasswordCallbacks = null;

    /**
     * @var array<int, Closure(Model, string): void>|null
     */
    protected ?array $passwordVerifiedCallbacks = null;

    /**
     * @return array<int, Closure(static): array<int, mixed>>
     */
    protected function coreNewPasswordRules(): array
    {
        return [];
    }

    /**
     * @return array<int, Closure(Model, string, string): ?array<string, mixed>>
     */
    protected function coreSavingPasswordCallbacks(): array
    {
        return [];
    }

    /**
     * @return array<int, Closure(Model, string): void>
     */
    protected function corePasswordVerifiedCallbacks(): array
    {
        return [];
    }

    /**
     * More rules for a password the user chooses, after those of Laravel's `Password::default()`.
     *
     * @param  Closure(static): array<int, mixed>  $rules
     */
    public function newPasswordRules(Closure $rules): static
    {
        $this->newPasswordRules ??= $this->coreNewPasswordRules();
        $this->newPasswordRules[] = $rules;

        return $this;
    }

    /**
     * @return array<int, mixed>
     */
    public function getNewPasswordRules(): array
    {
        $rules = [];

        foreach ($this->newPasswordRules ??= $this->coreNewPasswordRules() as $callback) {
            $rules = [...$rules, ...$callback($this)];
        }

        return $rules;
    }

    /**
     * Before a new password is saved, in the transaction that saves it, with the user still holding the
     * previous one. `$reason` is `change`, `reset`, or one of a plugin. An exception
     * refuses the password; the columns returned are saved with it.
     *
     * @param  Closure(Model, string, string): ?array<string, mixed>  $callback
     */
    public function savingPassword(Closure $callback): static
    {
        $this->savingPasswordCallbacks ??= $this->coreSavingPasswordCallbacks();
        $this->savingPasswordCallbacks[] = $callback;

        return $this;
    }

    /**
     * @return array<string, mixed> The columns to save with the password.
     */
    public function savingPasswordFor(Model $user, string $password, string $reason): array
    {
        $attributes = [];

        foreach ($this->savingPasswordCallbacks ??= $this->coreSavingPasswordCallbacks() as $callback) {
            $attributes = [...$attributes, ...($callback($user, $password, $reason) ?? [])];
        }

        return $attributes;
    }

    /**
     * Once the password typed on signing in was right, before the authentication steps.
     *
     * @param  Closure(Model, string): void  $callback
     */
    public function passwordVerified(Closure $callback): static
    {
        $this->passwordVerifiedCallbacks ??= $this->corePasswordVerifiedCallbacks();
        $this->passwordVerifiedCallbacks[] = $callback;

        return $this;
    }

    public function passwordWasVerified(Model $user, string $password): void
    {
        foreach ($this->passwordVerifiedCallbacks ??= $this->corePasswordVerifiedCallbacks() as $callback) {
            $callback($user, $password);
        }
    }
}
