<?php

namespace Datalogix\Guardian\Tests\Fixtures\Users;

use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\MustVerifyEmail;

/**
 * An unverified user of a provider that is not Eloquent, like the `database` one.
 */
class NonEloquentUnverifiedUser extends GenericUser implements MustVerifyEmail
{
    public function __construct()
    {
        parent::__construct(['id' => 1, 'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'x', 'remember_token' => null]);
    }

    public function hasVerifiedEmail()
    {
        return false;
    }

    public function markEmailAsVerified()
    {
        return false;
    }

    public function markEmailAsUnverified()
    {
        return true;
    }

    public function sendEmailVerificationNotification() {}

    public function getEmailForVerification()
    {
        return $this->email;
    }
}
