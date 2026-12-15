<?php

namespace Datalogix\Guardian\Exceptions;

class FacadeConfigurationException extends ConfigurationException
{
    public static function configurationMethodCalled(string $method): self
    {
        return new self(
            "`Guardian::{$method}()` would change the fortress of the current request, which serves the next ones too. "
            .'Configure the fortress where it is registered.'
        );
    }
}
