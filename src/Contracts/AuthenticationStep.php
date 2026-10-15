<?php

namespace Datalogix\Guardian\Contracts;

use Datalogix\Guardian\Support\SignIn;

/**
 * A step between proving who the user is and signing them in, such as a second factor.
 * Kept by the fortress across requests (and by Octane across users): the state goes in the session.
 */
interface AuthenticationStep extends PendingAuthStep
{
    /**
     * The first step that requires it stops signing in, after the others were cleared.
     */
    public function isRequired(SignIn $signIn): bool;

    /**
     * Keeps in the session what its page needs. A ValidationException is shown on the page signing in.
     */
    public function start(SignIn $signIn): void;

    /**
     * The response sending the user to its page.
     */
    public function response(): mixed;
}
