<?php

namespace Datalogix\Guardian\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The user is gone: listeners delete what they keep about them in their own tables and files.
 */
class ForgettingUserData
{
    use Dispatchable;

    /**
     * @param  bool  $secretsOnly  Soft deleted, the user may come back: only tokens and secrets go now, the rest once force deleted.
     */
    public function __construct(
        public readonly Model $user,
        public readonly bool $secretsOnly = false,
    ) {}
}
