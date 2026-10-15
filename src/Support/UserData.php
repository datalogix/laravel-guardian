<?php

namespace Datalogix\Guardian\Support;

use Datalogix\Guardian\Events\ForgettingUserData;
use Illuminate\Database\Eloquent\Model;

/**
 * What the plugins keep about a user, like IP addresses and browsers, which must go with the account.
 */
class UserData
{
    public function forget(Model $user): void
    {
        event(new ForgettingUserData($user));
    }

    /**
     * For a soft deleted user, who may come back: the secrets the plugins keep go at once, the rest once
     * it is force deleted.
     */
    public function forgetSecrets(Model $user): void
    {
        event(new ForgettingUserData($user, secretsOnly: true));
    }
}
