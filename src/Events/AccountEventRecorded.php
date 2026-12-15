<?php

namespace Datalogix\Guardian\Events;

use Carbon\CarbonImmutable;
use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Something happened to an account, with the IP address and user agent of the request (null on the console and in
 * queues), personal data as they are: listeners keep it or tell the user. Not for a queued listener: the fortress
 * can't be serialized; dispatch a job of your own with what it needs.
 */
class AccountEventRecorded
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $details  Like the `method`, `provider`, `count` or `notes`.
     * @param  string|null  $mailTo  Another address than the user's to tell, like an address the user no longer has.
     * @param  bool  $notifyUser  False when it is only to be kept: whoever notifies the user of a security event
     *                            skips it.
     * @param  CarbonImmutable  $occurredAt  In the time zone of the application: immutable, as every listener reads it.
     */
    public function __construct(
        public readonly Fortress $fortress,
        public readonly Model $user,
        public readonly AccountEventType $type,
        public readonly array $details,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent,
        public readonly CarbonImmutable $occurredAt,
        public readonly ?string $mailTo = null,
        public readonly bool $notifyUser = true,
    ) {}
}
