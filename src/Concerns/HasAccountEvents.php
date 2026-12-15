<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Illuminate\Database\Eloquent\Model;

/**
 * What happens to the accounts of the fortress, told to the listeners: Guardian keeps and sends nothing itself.
 */
trait HasAccountEvents
{
    /**
     * Dispatches `AccountEventRecorded`, for the listeners to keep it, or to tell the user of a security event.
     *
     * @param  array<string, mixed>  $details  Like the `method`, `provider`, `count` or `notes`.
     * @param  string|null  $mailTo  Another address than the user's to tell, like an address the user no longer has.
     * @param  bool  $notifyUser  False to only keep it: the user is not told, even of a security event.
     */
    public function recordAccountEvent(Model $user, AccountEventType $type, array $details = [], ?string $mailTo = null, bool $notifyUser = true): void
    {
        event(new AccountEventRecorded($this, $user, $type, $details, RequestOrigin::ip(), RequestOrigin::userAgent(), now()->toImmutable(), $mailTo, $notifyUser));
    }
}
