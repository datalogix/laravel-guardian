<?php

namespace Datalogix\Guardian\Listeners;

use Datalogix\Guardian\Guardian;
use Illuminate\Database\Eloquent\Model;

/**
 * Once the user is gone for good: a soft-deleted one may still be restored, so it only loses its secrets.
 */
class ForgetDeletedUser
{
    public function __construct(protected bool $secretsOnly) {}

    public function __invoke(Model $user): void
    {
        Guardian::forgetUser($user, $this->secretsOnly);
    }
}
