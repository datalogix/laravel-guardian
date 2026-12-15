<?php

namespace Datalogix\Guardian\Support\Registries;

use Closure;
use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Exceptions\EnumRegistrationConfigurationException;
use ValueError;

/**
 * The kinds of account events, from the core and the plugins, by value (what keeps them keeps only the value, read
 * back in any fortress), and how each login method is told.
 */
class EventTypes
{
    use RegistersEnums;

    /**
     * @var array<string, AccountEventType>
     */
    protected array $accountEvents = [];

    /**
     * How a login happened, by its method, as its account event tells it.
     *
     * @var array<string, Closure(array<string, mixed>): string>
     */
    protected array $loginDescribers = [];

    /**
     * How a failed login happened, by its method: a wrong code is not a wrong password.
     *
     * @var array<string, Closure(array<string, mixed>): string>
     */
    protected array $failedLoginDescribers = [];

    /**
     * @param  class-string<AccountEventType>  ...$enums
     *
     * @throws EnumRegistrationConfigurationException When a class is not such an enum backed by strings, or takes a value in use.
     */
    public function addAccountEvents(string ...$enums): static
    {
        $this->accountEvents = $this->mergeEnumCases($this->accountEvents, $enums, AccountEventType::class);

        return $this;
    }

    /**
     * `$describe` gets the details kept with the login, like the `provider`, and `$describeFailure` those
     * of a failed one. Registering a method again replaces both: without `$describeFailure`, its failures read
     * as any failed login.
     *
     * @param  Closure(array<string, mixed>): string  $describe
     * @param  (Closure(array<string, mixed>): string)|null  $describeFailure
     */
    public function addLoginMethod(string $method, Closure $describe, ?Closure $describeFailure = null): static
    {
        $this->loginDescribers[$method] = $describe;

        if ($describeFailure instanceof Closure) {
            $this->failedLoginDescribers[$method] = $describeFailure;
        } else {
            unset($this->failedLoginDescribers[$method]);
        }

        return $this;
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public function describeLogin(mixed $method, array $details = []): string
    {
        // Read back from where a plugin kept it: anything but a string is an unknown method.
        if (is_string($method) && isset($this->loginDescribers[$method])) {
            return ($this->loginDescribers[$method])($details);
        }

        return __('Logged in');
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public function describeFailedLogin(mixed $method, array $details = []): string
    {
        // Read back from where a plugin kept it: anything but a string is an unknown method.
        if (is_string($method) && isset($this->failedLoginDescribers[$method])) {
            return ($this->failedLoginDescribers[$method])($details);
        }

        return __('Failed login');
    }

    /**
     * @return array<int, AccountEventType>
     */
    public function accountEvents(): array
    {
        return array_values($this->accountEvents);
    }

    public function getAccountEvent(string $value): ?AccountEventType
    {
        return $this->accountEvents[$value] ?? null;
    }

    /**
     * Like `from()` of an enum: an unknown value is a mistake in the configuration.
     *
     * @throws ValueError When no enum registered has the value.
     */
    public function accountEventFrom(AccountEventType|string $event): AccountEventType
    {
        if ($event instanceof AccountEventType) {
            return $event;
        }

        return $this->getAccountEvent($event) ?? throw new ValueError("\"{$event}\" is not a valid account event: register its enum with Guardian::registerAccountEvents().");
    }
}
