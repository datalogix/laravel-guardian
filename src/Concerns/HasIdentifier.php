<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Contracts\IdentifierType;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\IdentifierConfigurationException;
use Datalogix\Guardian\Support\Registries\Identifiers;

trait HasIdentifier
{
    protected IdentifierType $identifierType = Identifier::Email;

    /**
     * A string is the value of a registered identifier, like `username` or `cpf`; `null` keeps the one set before.
     *
     * @throws IdentifierConfigurationException When no identifier registered has that value.
     */
    public function identifierType(IdentifierType|string|null $identifierType): static
    {
        $this->identifierType = $identifierType === null ? $this->identifierType : app(Identifiers::class)->from($identifierType);

        return $this;
    }

    public function getIdentifierType(): IdentifierType
    {
        return $this->identifierType;
    }
}
