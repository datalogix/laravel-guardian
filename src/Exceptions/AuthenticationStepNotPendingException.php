<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;

/**
 * A step was completed for a login that is not waiting on it, like an expired one.
 */
class AuthenticationStepNotPendingException extends GuardianException
{
    public function __construct(string $message, public readonly string $fortressId)
    {
        parent::__construct($message);
    }

    public static function forStep(string $fortressId, string $step): self
    {
        return new self("No login of the fortress [{$fortressId}] is waiting on the authentication step [{$step}] for this user.", $fortressId);
    }

    /**
     * Forgets the login and sends the user back to log in, unless the page of the step catches it.
     */
    public function render(): mixed
    {
        $fortress = app(FortressRegistry::class)->get($this->fortressId);

        app(PostAuthenticationFlow::class)->abandon($fortress);

        return $fortress->getFrameworkAdapter()->redirect($fortress->getLoginOrHomeUrl());
    }
}
