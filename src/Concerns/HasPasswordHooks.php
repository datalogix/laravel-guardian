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
     * @var array<string, Closure(static): array<int, mixed>>
     */
    protected array $newPasswordRules = [];

    /**
     * @var array<string, Closure(Model, string, string, static): ?array<string, mixed>>
     */
    protected array $savingPasswordHooks = [];

    /**
     * @var array<string, Closure(Model, string, static): void>
     */
    protected array $passwordVerifiedHooks = [];

    /**
     * More rules for a password the user chooses, after those of Laravel's `Password::default()`. On a change or a
     * reset, those of the other fortresses of the user count too.
     *
     * @param  Closure(static): array<int, mixed>  $rules
     */
    public function newPasswordRules(string $name, Closure $rules): static
    {
        $this->newPasswordRules[$name] = $rules;

        return $this;
    }

    public function withoutNewPasswordRules(string $name): static
    {
        unset($this->newPasswordRules[$name]);

        return $this;
    }

    /**
     * @return array<int, mixed>
     */
    public function getNewPasswordRules(): array
    {
        $rules = [];

        foreach ($this->newPasswordRules as $callback) {
            $rules = [...$rules, ...$callback($this)];
        }

        return $rules;
    }

    /**
     * Before a new password is saved, in the transaction that saves it, with the user still holding the previous one.
     * `$reason` is `change`, `reset`, or one of a plugin. An exception refuses the password; the columns returned are
     * saved with it, but never the password column. The password is the same in every fortress of the user: the hooks
     * of each one whose users model it is, and which `canAccess()` it, run too, after those of the current one.
     * Registering doesn't run them, as the user isn't saved yet.
     *
     * @param  Closure(Model, string, string, static): ?array<string, mixed>  $callback
     */
    public function savingPassword(string $name, Closure $callback): static
    {
        $this->savingPasswordHooks[$name] = $callback;

        return $this;
    }

    public function withoutSavingPassword(string $name): static
    {
        unset($this->savingPasswordHooks[$name]);

        return $this;
    }

    /**
     * Runs the `savingPassword()` hooks: called by `storePassword()` of `SavesNewPassword`, which runs those of every
     * fortress of the user.
     *
     * @return array<string, mixed> The columns to save with the password.
     */
    public function collectSavingPasswordAttributes(Model $user, string $password, string $reason): array
    {
        $attributes = [];

        foreach ($this->savingPasswordHooks as $callback) {
            $attributes = [...$attributes, ...($callback($user, $password, $reason, $this) ?? [])];
        }

        return $attributes;
    }

    /**
     * Once the password typed on logging in was right, for a user the fortress lets in, before the authentication
     * steps.
     *
     * @param  Closure(Model, string, static): void  $callback
     */
    public function passwordVerified(string $name, Closure $callback): static
    {
        $this->passwordVerifiedHooks[$name] = $callback;

        return $this;
    }

    public function withoutPasswordVerified(string $name): static
    {
        unset($this->passwordVerifiedHooks[$name]);

        return $this;
    }
}
