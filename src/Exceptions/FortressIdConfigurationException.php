<?php

namespace Datalogix\Guardian\Exceptions;

class FortressIdConfigurationException extends ConfigurationException
{
    public static function missing(): self
    {
        return new self('A fortress has been registered without an `id()`.');
    }

    public static function invalid(string $id): self
    {
        return new self("The fortress id [{$id}] may only have letters, digits, dashes and underscores.");
    }

    public static function reserved(string $id): self
    {
        return new self("The fortress id [{$id}] is reserved: Guardian keeps the session data shared by the fortresses of a guard under `guardian.{$id}.`.");
    }

    public static function tooLong(string $id, int $max): self
    {
        return new self("The fortress id [{$id}] exceeds the maximum length of {$max} characters: the plugins keep it in columns of that size.");
    }
}
