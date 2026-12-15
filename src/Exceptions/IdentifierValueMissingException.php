<?php

namespace Datalogix\Guardian\Exceptions;

class IdentifierValueMissingException extends GuardianException
{
    public static function forUser(string $fortressId, string $identifierColumn, string|int $userId): self
    {
        return new self("The user [{$userId}] has no [{$identifierColumn}], the identifier of the fortress [{$fortressId}]: no password reset link can be made for it. Fill it in, or give the fortress an `identifierType()` every user has.");
    }
}
