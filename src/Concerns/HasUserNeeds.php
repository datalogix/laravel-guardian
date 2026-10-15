<?php

namespace Datalogix\Guardian\Concerns;

use Closure;

/**
 * What the features of the fortress, and of its plugins, need from its users, checked on validating
 * the fortresses: a closure gets the fortress.
 */
trait HasUserNeeds
{
    /**
     * @var array<string, Closure(static): bool>|null
     */
    protected ?array $userCreators = null;

    /**
     * @var array<string, Closure(static): bool>|null
     */
    protected ?array $emailSenders = null;

    /**
     * @var array<string, Closure(static): bool>
     */
    protected array $userTellers = [];

    /**
     * @return array<string, Closure(static): bool>
     */
    protected function coreUserCreators(): array
    {
        return [
            'sign-up' => fn () => $this->getSignUpFeature()->hasFeature(),
        ];
    }

    /**
     * @return array<string, Closure(static): bool>
     */
    protected function coreEmailSenders(): array
    {
        return [
            'sign-up' => fn () => $this->getSignUpFeature()->hasFeature(),
            'password-reset' => fn () => $this->getForgotPasswordFeature()->hasFeature() || $this->getResetPasswordFeature()->hasFeature(),
            'email-verification' => fn () => $this->isEmailVerificationRequired(),
        ];
    }

    /**
     * Creates accounts while `$when` is true: one of a `MustVerifyEmail` model then needs `emailVerification()`.
     */
    public function createsUsersWhen(string $name, Closure $when): static
    {
        $this->userCreators ??= $this->coreUserCreators();
        $this->userCreators[$name] = $when;

        return $this;
    }

    public function createsUsers(): bool
    {
        foreach ($this->userCreators ??= $this->coreUserCreators() as $when) {
            if ($when($this)) {
                return true;
            }
        }

        return false;
    }

    /**
     * E-mails users while `$when` is true: signing in with another login than the e-mail then needs an `email` column.
     */
    public function sendsEmailsWhen(string $name, Closure $when): static
    {
        $this->emailSenders ??= $this->coreEmailSenders();
        $this->emailSenders[$name] = $when;

        return $this;
    }

    public function sendsEmails(): bool
    {
        foreach ($this->emailSenders ??= $this->coreEmailSenders() as $when) {
            if ($when($this)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tells the users of the security events while `$when` is true, like by e-mail: without any, `php artisan
     * about` warns that they are only recorded.
     */
    public function tellsUsersWhen(string $name, Closure $when): static
    {
        $this->userTellers[$name] = $when;

        return $this;
    }

    public function tellsUsers(): bool
    {
        foreach ($this->userTellers as $when) {
            if ($when($this)) {
                return true;
            }
        }

        return false;
    }
}
