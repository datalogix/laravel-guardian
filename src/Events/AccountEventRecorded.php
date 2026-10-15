<?php

namespace Datalogix\Guardian\Events;

use Carbon\CarbonInterface;
use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Something happened to an account, with where it happened read while handling the request: listeners keep
 * or show it.
 */
class AccountEventRecorded
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $details  Like the `method`, `provider`, `count` or `notes`.
     * @param  string|null  $mailTo  Another address than the user's to tell, like an address the user no longer has.
     * @param  bool  $tellUser  False when it is only to be kept: whoever tells the user of a security event skips it.
     */
    public function __construct(
        public readonly Fortress $fortress,
        public readonly Model $user,
        public readonly AccountEventType $event,
        public readonly array $details,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent,
        public readonly CarbonInterface $time,
        public readonly ?string $mailTo = null,
        public readonly bool $tellUser = true,
    ) {}
}
