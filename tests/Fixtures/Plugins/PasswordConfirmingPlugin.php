<?php

namespace Datalogix\Guardian\Tests\Fixtures\Plugins;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\AbstractPlugin;
use Datalogix\GuardianPluginKit\Exceptions\PasswordConfirmationConfigurationException;

/**
 * A page of a plugin that asks for the password to be confirmed first.
 */
class PasswordConfirmingPlugin extends AbstractPlugin
{
    public function getId(): string
    {
        return 'secret-page';
    }

    public function validate(Fortress $fortress): void
    {
        if (! $fortress->getPasswordConfirmationFeature()->hasFeature()) {
            throw PasswordConfirmationConfigurationException::missing($fortress->getId(), 'secretPage');
        }
    }
}
