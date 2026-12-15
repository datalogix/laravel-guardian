<?php

namespace Datalogix\Guardian\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A user was deleted (soft deleted: `secretsOnly`), or `Guardian::forgetUser()` was called, once the transaction
 * commits: listeners delete what they keep about them in their own tables and files, and one that throws doesn't
 * bring the user back. Not for a queued listener: the model would be serialized with its password hash and secrets,
 * and may be gone by then; queue a job with `authenticatableId` and `authenticatableType` instead.
 */
class ForgettingUserData
{
    use Dispatchable;

    public readonly int|string $authenticatableId;

    /**
     * The morph class of the model, as other tables keep it.
     */
    public readonly string $authenticatableType;

    /**
     * @param  bool  $secretsOnly  Soft deleted, the user may come back: only tokens and secrets go now, the rest once
     *                             force deleted.
     */
    public function __construct(
        public readonly Model $user,
        public readonly bool $secretsOnly = false,
    ) {
        $this->authenticatableId = $user->getKey();
        $this->authenticatableType = $user->getMorphClass();
    }
}
