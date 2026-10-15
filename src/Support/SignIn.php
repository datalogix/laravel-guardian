<?php

namespace Datalogix\Guardian\Support;

use Illuminate\Contracts\Auth\Authenticatable;

final class SignIn
{
    /**
     * @param  string  $method  How the user proved who they are: `password`, `sign_up`, or one of a plugin.
     * @param  array<string, mixed>  $context  Kept in the session until signing in ends, for the steps and the callbacks; never recorded.
     * @param  array<string, mixed>  $details  Recorded with the sign-in in the account events, such as the step that was passed.
     */
    public function __construct(
        public readonly Authenticatable $user,
        public readonly bool $remember = false,
        public readonly string $method = 'password',
        public readonly array $context = [],
        public readonly array $details = [],
    ) {}
}
