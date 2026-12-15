<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Datalogix\Guardian\Actions\ResetPassword;

/**
 * Resets a password with the ResetPassword action, confirmed as typed.
 */
trait ResetsPasswordThroughTheAction
{
    protected function resetTo(string $email, string $token, string $password): string
    {
        return app(ResetPassword::class)([
            'token' => $token,
            'identifier' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }
}
