<?php

namespace Datalogix\Guardian\Support\Security;

use Datalogix\Guardian\Guardian;
use Illuminate\Validation\Rules\Password;

/**
 * The rules of a password the user chooses, with those the plugins add.
 */
class NewPasswordRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function forForm(): array
    {
        return [
            // Those of the plugins last, and only for a password every other rule accepts: one may ask a service.
            'password' => [
                'bail',
                'required',
                'string',
                ...(config('hashing.driver') === 'bcrypt' ? [new HashablePassword] : []),
                Password::default(),
                'confirmed',
                ...Guardian::getNewPasswordRules(),
            ],
            'password_confirmation' => ['required', 'string'],
        ];
    }
}
