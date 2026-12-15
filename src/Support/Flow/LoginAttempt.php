<?php

namespace Datalogix\Guardian\Support\Flow;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * `$context` is kept in the session while a step is pending, for the steps and the callbacks, and never recorded:
 * once the user is logged in, `loginDetails()`, `afterLogin()` and `LoggedIn` also find in it what `loginContext()`
 * adds, like `new_device` of the devices plugin. `$details` are recorded with the login in the account events, such
 * as the step that was passed.
 */
readonly class LoginAttempt
{
    /**
     * @param  string  $method  How the user proved who they are: `password`, `register`, or one of a plugin.
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public Authenticatable $user,
        public bool $remember = false,
        public string $method = 'password',
        public array $context = [],
        public array $details = [],
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function withContext(array $context): self
    {
        return new self($this->user, $this->remember, $this->method, [...$this->context, ...$context], $this->details);
    }
}
