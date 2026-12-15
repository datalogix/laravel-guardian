<?php

namespace Datalogix\Guardian\Exceptions;

class EnumRegistrationConfigurationException extends ConfigurationException
{
    public static function notAnEnumOf(string $enum, string $contract): self
    {
        return new self("[{$enum}] must be an enum implementing [{$contract}].");
    }

    public static function notStringBacked(string $enum): self
    {
        return new self("[{$enum}] must be backed by strings: its values are kept as strings, like the column of an identifier.");
    }

    public static function valueInUse(string $value, string $enum, string $existing): self
    {
        return new self("The value [{$value}] of [{$enum}] is already used by [{$existing}].");
    }
}
