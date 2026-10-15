<?php

namespace Datalogix\Guardian\Support;

use Closure;
use Datalogix\Guardian\Contracts\AccountEventType;
use InvalidArgumentException;
use ValueError;

/**
 * The kinds of account events, from the core and the plugins, by value: what keeps them keeps only the
 * value, read back in any fortress.
 */
class EventTypes
{
    /**
     * @var array<string, AccountEventType>
     */
    protected array $accountEvents = [];

    /**
     * How a sign-in happened, by its method, as its account event tells it.
     *
     * @var array<string, Closure(array<string, mixed>): string>
     */
    protected array $signInMethods = [];

    /**
     * @param  class-string<AccountEventType>  ...$enums
     */
    public function addAccountEvents(string ...$enums): static
    {
        $this->accountEvents = $this->add($this->accountEvents, $enums, AccountEventType::class);

        return $this;
    }

    /**
     * `$describe` gets the details kept with the sign-in, like the `provider`.
     *
     * @param  Closure(array<string, mixed>): string  $describe
     */
    public function addSignInMethod(string $method, Closure $describe): static
    {
        $this->signInMethods[$method] = $describe;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public function describeSignIn(string $method, array $details = []): string
    {
        return isset($this->signInMethods[$method]) ? ($this->signInMethods[$method])($details) : __('Signed in');
    }

    /**
     * @return array<int, AccountEventType>
     */
    public function accountEvents(): array
    {
        return array_values($this->accountEvents);
    }

    public function accountEvent(string $value): ?AccountEventType
    {
        return $this->accountEvents[$value] ?? null;
    }

    /**
     * Like `from()` of an enum: an unknown value is a mistake in the configuration.
     */
    public function accountEventFrom(AccountEventType|string $event): AccountEventType
    {
        if ($event instanceof AccountEventType) {
            return $event;
        }

        return $this->accountEvent($event) ?? throw new ValueError("\"{$event}\" is not a valid account event: register its enum with Guardian::registerAccountEvents().");
    }

    /**
     * @param  array<string, object>  $types
     * @param  array<int, string>  $enums
     * @return array<string, object>
     */
    protected function add(array $types, array $enums, string $contract): array
    {
        foreach ($enums as $enum) {
            if (! is_subclass_of($enum, $contract)) {
                throw new InvalidArgumentException("[{$enum}] must be an enum implementing [{$contract}].");
            }

            foreach ($enum::cases() as $case) {
                $existing = $types[$case->value] ?? null;

                if ($existing !== null && $existing !== $case) {
                    throw new InvalidArgumentException("The value [{$case->value}] of [{$enum}] is already used by [".$existing::class.'].');
                }

                $types[$case->value] = $case;
            }
        }

        return $types;
    }
}
