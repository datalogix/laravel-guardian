<?php

namespace Datalogix\Guardian\Testing\Fixtures\Steps;

use Datalogix\Guardian\AbstractAuthenticationStep;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

/**
 * Users named "Needs Terms" accept the terms before logging in.
 */
class AcceptTermsStep extends AbstractAuthenticationStep
{
    public function isRequired(LoginAttempt $login): bool
    {
        return $login->user instanceof Model && $login->user->getAttribute('name') === 'Needs Terms';
    }

    public function start(LoginAttempt $login): void
    {
        Session::put($this->sessionKey('terms.user'), $login->user->getAuthIdentifier());
    }

    public function getResponse(): string|Responsable
    {
        return AcceptTermsResponse::class;
    }

    public function hasPendingState(): bool
    {
        return Session::has($this->sessionKey('terms.user'));
    }

    public function clear(): void
    {
        Session::forget($this->sessionKey('terms.user'));
    }
}
