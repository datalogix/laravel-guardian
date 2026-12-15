<?php

namespace Datalogix\Guardian\Contracts;

use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Responsable;

/**
 * A step between proving who the user is and logging them in, such as a second factor.
 * Given to the fortress as a class, it is made through the container once per request, with its fortress as the
 * `fortress` parameter; given as an instance, it is kept across requests (and by Octane across users). Either way, the
 * state goes in the session.
 */
interface AuthenticationStep
{
    /**
     * Whether the login is waiting on this step, with the state `start()` kept: otherwise its page sends the user back to
     * log in.
     */
    public function hasPendingState(): bool;

    /**
     * The user the pending state is for, resolved once per request by the middleware of its page.
     */
    public function resolveUser(): ?Authenticatable;

    /**
     * Whether the pending state can still be finished by that user: when it can't, it is cleared and the user goes back
     * to log in.
     */
    public function canBeCompletedBy(?Authenticatable $user): bool;

    /**
     * Forgets the pending state. Called on every other step when one starts, when logging in ends and when the login is
     * abandoned, so it may find nothing to forget.
     */
    public function clear(): void;

    /**
     * Aborts the request when the user may not go on with the step: it returns nothing to check.
     * `AbstractAuthenticationStep` refuses with a 403 a user the fortress keeps out, and forgets the login.
     */
    public function authorize(?Authenticatable $user): void;

    /**
     * Whether this login needs the step. The first step that does pauses logging in, and the others are cleared. A
     * ValidationException, like one of `start()`, is shown on the page that went on with the login: login, register, or
     * the page of the step before it.
     */
    public function isRequired(LoginAttempt $login): bool;

    /**
     * Keeps in the session what its page needs. A ValidationException is shown as one of `isRequired()`.
     */
    public function start(LoginAttempt $login): void;

    /**
     * The response sending the user to its page, or its class, made through the container.
     *
     * @return class-string<Responsable>|Responsable
     */
    public function getResponse(): string|Responsable;
}
