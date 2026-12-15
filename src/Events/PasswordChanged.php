<?php

namespace Datalogix\Guardian\Events;

use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The password of a user was changed or reset, or a plugin saved a new one with `saveNewPassword()`: once the
 * transaction that saved it committed, after `RevokingAccess` (on a reset, also after the `PasswordReset` of
 * Laravel) and before its account event. `storePassword()` alone doesn't dispatch it.
 */
class PasswordChanged
{
    use Dispatchable;

    public function __construct(
        public readonly Fortress $fortress,
        public readonly Model $user,
    ) {}
}
