<?php

namespace Datalogix\Guardian\Support;

use Datalogix\Guardian\Contracts\Identifier;
use InvalidArgumentException;
use ValueError;

/**
 * What users can sign in with, from the core and the plugins, by value: `identifierKey('cpf')` finds it here.
 */
class Identifiers
{
    /**
     * @var array<string, Identifier>
     */
    protected array $identifiers = [];

    /**
     * @param  class-string<Identifier>  ...$enums
     */
    public function add(string ...$enums): static
    {
        foreach ($enums as $enum) {
            if (! is_subclass_of($enum, Identifier::class)) {
                throw new InvalidArgumentException("[{$enum}] must be an enum implementing [".Identifier::class.'].');
            }

            foreach ($enum::cases() as $case) {
                $existing = $this->identifiers[$case->value] ?? null;

                if ($existing !== null && $existing !== $case) {
                    throw new InvalidArgumentException("The value [{$case->value}] of [{$enum}] is already used by [".$existing::class.'].');
                }

                $this->identifiers[$case->value] = $case;
            }
        }

        return $this;
    }

    /**
     * @return array<int, Identifier>
     */
    public function all(): array
    {
        return array_values($this->identifiers);
    }

    public function get(string $value): ?Identifier
    {
        return $this->identifiers[$value] ?? null;
    }

    /**
     * Like `from()` of an enum: an unknown value is a mistake in the configuration.
     */
    public function from(Identifier|string $identifier): Identifier
    {
        if ($identifier instanceof Identifier) {
            return $identifier;
        }

        return $this->get($identifier) ?? throw new ValueError("\"{$identifier}\" is not a valid identifier: register its enum with Guardian::registerIdentifiers().");
    }
}
