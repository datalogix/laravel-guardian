<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Support\Flow\LoginAttempt;

/**
 * What runs around logging a user in, once the authentication steps are passed.
 */
trait HasLoginHooks
{
    /**
     * @var array<string, Closure(LoginAttempt, static): void>
     */
    protected array $beforeLoginHooks = [];

    /**
     * @var array<string, Closure(LoginAttempt, static): void>
     */
    protected array $afterLoginHooks = [];

    /**
     * @var array<string, Closure(LoginAttempt, static): array<string, mixed>>
     */
    protected array $loginContext = [];

    /**
     * @var array<string, Closure(LoginAttempt, static): array<string, mixed>>
     */
    protected array $loginDetails = [];

    /**
     * Once every step is passed, before the user is logged in: an exception keeps them out.
     *
     * @param  Closure(LoginAttempt, static): void  $callback
     */
    public function beforeLogin(string $name, Closure $callback): static
    {
        $this->beforeLoginHooks[$name] = $callback;

        return $this;
    }

    public function withoutBeforeLogin(string $name): static
    {
        unset($this->beforeLoginHooks[$name]);

        return $this;
    }

    /**
     * Once the user is logged in, the session regenerated and `LoggedIn` dispatched: an exception reaches the caller
     * with the user logged in.
     *
     * @param  Closure(LoginAttempt, static): void  $callback
     */
    public function afterLogin(string $name, Closure $callback): static
    {
        $this->afterLoginHooks[$name] = $callback;

        return $this;
    }

    public function withoutAfterLogin(string $name): static
    {
        unset($this->afterLoginHooks[$name]);

        return $this;
    }

    /**
     * What is known of the login once the user is logged in, like whether the browser is new to them: `$context` runs
     * before the details, and what it returns joins the context `loginDetails()`, `LoggedIn` and `afterLogin()` get.
     * One of the same name takes the place of the first.
     *
     * @param  Closure(LoginAttempt, static): array<string, mixed>  $context
     */
    public function loginContext(string $name, Closure $context): static
    {
        $this->loginContext[$name] = $context;

        return $this;
    }

    public function withoutLoginContext(string $name): static
    {
        unset($this->loginContext[$name]);

        return $this;
    }

    /**
     * The `loginContext()` callbacks.
     *
     * @return array<string, Closure(LoginAttempt, static): array<string, mixed>>
     */
    public function getLoginContext(): array
    {
        return $this->loginContext;
    }

    /**
     * Details recorded with the login in the account events, like whether it came from a new device: `$details`
     * runs once the user is logged in, before the event is recorded. One of the same name takes the place of the first.
     *
     * @param  Closure(LoginAttempt, static): array<string, mixed>  $details
     */
    public function loginDetails(string $name, Closure $details): static
    {
        $this->loginDetails[$name] = $details;

        return $this;
    }

    public function withoutLoginDetails(string $name): static
    {
        unset($this->loginDetails[$name]);

        return $this;
    }

    /**
     * The `loginDetails()` callbacks.
     *
     * @return array<string, Closure(LoginAttempt, static): array<string, mixed>>
     */
    public function getLoginDetails(): array
    {
        return $this->loginDetails;
    }
}
