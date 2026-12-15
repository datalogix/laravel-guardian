<?php

namespace Datalogix\Guardian\Support\Flow;

use Closure;
use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Model;

/**
 * What logging in reads of a fortress, given by `getLoginSettings()`: the hooks of `passwordVerified()`,
 * `beforeLogin()`, `loginContext()`, `loginDetails()` and `afterLogin()`, `authenticationStepTimeoutSeconds()`, and
 * the pause on an account of `login(maxAttemptsPerAccount:, accountDecaySeconds:)`.
 *
 * @template TFortress of Fortress
 */
readonly class LoginSettings
{
    /**
     * @param  array<string, Closure(Model, string, TFortress): void>  $passwordVerified
     * @param  array<string, Closure(LoginAttempt, TFortress): void>  $beforeLogin
     * @param  array<string, Closure(LoginAttempt, TFortress): array<string, mixed>>  $context
     * @param  array<string, Closure(LoginAttempt, TFortress): array<string, mixed>>  $details
     * @param  array<string, Closure(LoginAttempt, TFortress): void>  $afterLogin
     * @param  int|false  $authenticationStepTimeoutSeconds  `false` waits on the steps for ever.
     * @param  int|false  $maxAttemptsPerAccount  `false` never pauses an account.
     */
    public function __construct(
        public array $passwordVerified,
        public array $beforeLogin,
        public array $context,
        public array $details,
        public array $afterLogin,
        public int|false $authenticationStepTimeoutSeconds,
        public int|false $maxAttemptsPerAccount,
        public int $accountDecaySeconds,
    ) {}
}
