<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Contracts\Identifier;
use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Support\Identifiers;

trait HasIdentifier
{
    protected Identifier $identifierKey = IdentifierKey::Email;

    /**
     * A string is the value of a registered identifier, like `username` or `cpf`.
     */
    public function identifierKey(Identifier|string $identifierKey): static
    {
        $this->identifierKey = app(Identifiers::class)->from($identifierKey);

        return $this;
    }

    public function getIdentifierKey(): Identifier
    {
        return $this->identifierKey;
    }
}
