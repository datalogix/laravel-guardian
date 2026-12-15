<?php

namespace Datalogix\Guardian\Support\Registries;

use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Exceptions\EnumRegistrationConfigurationException;
use Datalogix\Guardian\Exceptions\IdentifierConfigurationException;

/**
 * What users can log in with, from the core and the plugins, by value: `identifierType('cpf')` finds it here.
 */
class Identifiers
{
    use RegistersEnums;

    /**
     * @var array<string, IdentifierType>
     */
    protected array $identifiers = [];

    /**
     * @param  class-string<IdentifierType>  ...$enums
     *
     * @throws EnumRegistrationConfigurationException When a class is not such an enum backed by strings, or takes a value in use.
     */
    public function add(string ...$enums): static
    {
        $this->identifiers = $this->mergeEnumCases($this->identifiers, $enums, IdentifierType::class);

        return $this;
    }

    /**
     * @return array<int, IdentifierType>
     */
    public function all(): array
    {
        return array_values($this->identifiers);
    }

    public function get(string $value): ?IdentifierType
    {
        return $this->identifiers[$value] ?? null;
    }

    /**
     * Like `from()` of an enum: an unknown value is a mistake in the configuration. A case is returned as it is,
     * registered or not: registering is only what finds it by value.
     *
     * @throws IdentifierConfigurationException When no enum registered has the value.
     */
    public function from(IdentifierType|string $identifier): IdentifierType
    {
        if ($identifier instanceof IdentifierType) {
            return $identifier;
        }

        return $this->get($identifier) ?? throw IdentifierConfigurationException::notRegistered($identifier, array_keys($this->identifiers));
    }
}
