<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Support\Registries\EventTypes;
use Datalogix\Guardian\Support\Registries\NamedConditions;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Illuminate\Database\Eloquent\Model;
use ValueError;

/**
 * What happens to the accounts of the fortress, told to the listeners: Guardian keeps and sends nothing itself, and
 * what notifies the users says so with `notifiesUsersWhen()`.
 */
trait HasAccountEvents
{
    protected NamedConditions $userNotifiers;

    protected function initializeHasAccountEvents(): void
    {
        $this->userNotifiers = new NamedConditions;
    }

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

    /**
     * Tells the users of the account events for which `$when`, given the event and the fortress, is true, like a
     * plugin sending them by e-mail.
     *
     * @param  Closure(AccountEventType, static): bool  $when
     */
    public function notifiesUsersWhen(string $name, Closure $when): static
    {
        $this->userNotifiers->put($name, $when);

        return $this;
    }

    public function withoutUserNotification(string $name): static
    {
        $this->userNotifiers->remove($name);

        return $this;
    }

    /**
     * Whether something tells the users of the account event, like a plugin requiring it in `validate()`.
     *
     * @throws ValueError When no enum registered has the value.
     */
    public function notifiesUsersOf(AccountEventType|string $event): bool
    {
        return $this->userNotifiers->any(app(EventTypes::class)->accountEventFrom($event), $this);
    }
}
