<?php

namespace Datalogix\Guardian\Exceptions;

class RegistrationConfigurationException extends ConfigurationException
{
    public static function invalidFieldName(string $fortressId, string $name): self
    {
        return new self("The registration field [{$name}] of the fortress [{$fortressId}] has an invalid name: it becomes the key of `fields.{$name}`, so give it a name that is not empty, without `.` or `*`.");
    }
}
