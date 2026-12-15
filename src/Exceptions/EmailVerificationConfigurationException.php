<?php

namespace Datalogix\Guardian\Exceptions;

class EmailVerificationConfigurationException extends ConfigurationException
{
    public static function notNotifiable(string $modelClass): self
    {
        return new self("The model [{$modelClass}] must use the `Notifiable` trait to receive the verification e-mail.");
    }

    public static function missingPromptPage(string $fortressId): self
    {
        return new self(
            "The fortress [{$fortressId}] requires e-mail verification (`isRequired: true`) without its prompt page "
            .'(`promptRouteAction: false`): users with an unverified e-mail would get in, as the requirement has no page '
            .'to send them to. Turn the prompt on, or pass `isRequired: false`.'
        );
    }

    public static function missingVerifyPage(string $fortressId): self
    {
        return new self(
            "The fortress [{$fortressId}] requires e-mail verification (`isRequired: true`) without its verify page "
            .'(`verifyRouteAction: false`): no verification e-mail could be sent, and its users would be stuck on the prompt.'
        );
    }

    public static function missingVerifyPageForNewUsers(string $fortressId, string $modelClass): self
    {
        return new self(
            "The fortress [{$fortressId}] registers [{$modelClass}] users, which implement `MustVerifyEmail`, without "
            .'the verify page of `emailVerification()`: the verification e-mail Laravel sends them would link to a route that does not exist.'
        );
    }
}
