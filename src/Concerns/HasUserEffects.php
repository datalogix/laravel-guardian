<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Support\Registries\NamedConditions;

/**
 * What the features of the fortress, and of its plugins, do to its users: `createsUsers()` and `sendsEmails()` are
 * checked when the fortresses are validated.
 */
trait HasUserEffects
{
    // Created on first use, not in an initialize method: the initialize methods of HasEmailVerification,
    // HasPasswordReset and HasRegistration run first, in the order of the traits, and already add to them.
    protected ?NamedConditions $userCreators = null;

    protected ?NamedConditions $emailSenders = null;

    protected function userCreators(): NamedConditions
    {
        return $this->userCreators ??= new NamedConditions;
    }

    protected function emailSenders(): NamedConditions
    {
        return $this->emailSenders ??= new NamedConditions;
    }

    /**
     * Creates accounts while `$when` is true: while Laravel's `SendEmailVerificationNotification` listener is
     * registered, one of a `MustVerifyEmail` model then needs the verify page of `emailVerification()`, which that
     * e-mail links to.
     *
     * @param  Closure(static): bool  $when
     */
    public function createsUsersWhen(string $name, Closure $when): static
    {
        $this->userCreators()->put($name, $when);

        return $this;
    }

    public function withoutUserCreation(string $name): static
    {
        $this->userCreators()->remove($name);

        return $this;
    }

    public function createsUsers(): bool
    {
        return $this->userCreators()->any($this);
    }

    /**
     * E-mails users while `$when` is true: logging in with another identifier than the e-mail then needs an `email`
     * column.
     *
     * @param  Closure(static): bool  $when
     */
    public function sendsEmailsWhen(string $name, Closure $when): static
    {
        $this->emailSenders()->put($name, $when);

        return $this;
    }

    public function withoutEmailSending(string $name): static
    {
        $this->emailSenders()->remove($name);

        return $this;
    }

    public function sendsEmails(): bool
    {
        return $this->emailSenders()->any($this);
    }
}
