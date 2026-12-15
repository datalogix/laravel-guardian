<?php

namespace Datalogix\Guardian\Exceptions;

class IdentifierConfigurationException extends ConfigurationException
{
    /**
     * @param  array<int, string>  $registeredValues
     */
    public static function notRegistered(string $value, array $registeredValues): self
    {
        $registered = implode(', ', $registeredValues);

        return new self("No identifier registered has the value [{$value}] (registered: {$registered}): register its enum with `Guardian::registerIdentifiers()`, or give the case of the enum.");
    }

    public static function maskWithoutToken(string $fortressId, string $identifierClass, string $mask): self
    {
        return new self(
            "The identifier [{$identifierClass}] of the fortress [{$fortressId}] has the mask [{$mask}], without `9`, `a` or `*`: "
            .'give the template of an Alpine `x-mask`, like `999.999.999-99`, not the name of a preset.'
        );
    }

    public static function missingColumn(string $fortressId, string $modelClass, string $column): self
    {
        return new self("The users of the fortress [{$fortressId}] log in with the identifier [{$column}], but the model [{$modelClass}] has no [{$column}] column: add it, or give the fortress another `identifierType()`.");
    }

    public static function missingEmailColumn(string $fortressId, string $modelClass): self
    {
        return new self(
            "The fortress [{$fortressId}] e-mails its users, like for the registration, password reset or e-mail verification, "
            ."but the model [{$modelClass}] has no [email] column."
        );
    }
}
