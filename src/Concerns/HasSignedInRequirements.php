<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Actions\Logout;
use Datalogix\Guardian\Exceptions\SignedInRequirementException;
use Datalogix\Guardian\Response\Redirector;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;

/**
 * What a user must do right after signing in or up, before reaching the page they wanted.
 */
trait HasSignedInRequirements
{
    /**
     * In the order they are checked: the first one unmet sends the user to its page.
     *
     * @var array<string, array{check: Closure, redirect: Closure}>|null
     */
    protected ?array $signedInRequirements = null;

    /**
     * @return array<string, array{check: Closure, redirect: Closure}>
     */
    protected function coreSignedInRequirements(): array
    {
        return [
            'email-verification' => [
                'check' => fn (?Authenticatable $user) => $this->isEmailVerificationRequired()
                    && $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail(),
                'redirect' => function () {
                    if ($this->getEmailVerificationPromptFeature()->hasFeature()) {
                        return Redirector::redirect($this->emailVerificationPromptUrl());
                    }

                    app(Logout::class)();

                    return Redirector::redirectToLogin();
                },
            ],
        ];
    }

    /**
     * `check` gets the user signed in and the fortress; `redirect` the fortress.
     * A requirement of the same name is replaced where it is, unless `before` or `after` moves it.
     *
     * @param  Closure(?Authenticatable, static): bool  $check
     * @param  Closure(static): mixed  $redirect
     */
    public function signedInRequirement(string $name, Closure $check, Closure $redirect, ?string $before = null, ?string $after = null): static
    {
        $this->signedInRequirements ??= $this->coreSignedInRequirements();

        $requirement = ['check' => $check, 'redirect' => $redirect];
        $position = $before ?? $after;

        if ($position === null) {
            $this->signedInRequirements[$name] = $requirement;

            return $this;
        }

        if ($position === $name || ! array_key_exists($position, $this->signedInRequirements)) {
            throw SignedInRequirementException::unknownPosition($this->getId(), $name, $position);
        }

        unset($this->signedInRequirements[$name]);

        $offset = array_search($position, array_keys($this->signedInRequirements), true) + ($before === null ? 1 : 0);

        $this->signedInRequirements = array_slice($this->signedInRequirements, 0, $offset, true)
            + [$name => $requirement]
            + array_slice($this->signedInRequirements, $offset, null, true);

        return $this;
    }

    public function withoutSignedInRequirement(string $name): static
    {
        $this->signedInRequirements ??= $this->coreSignedInRequirements();

        unset($this->signedInRequirements[$name]);

        return $this;
    }

    /**
     * @return array<string, array{check: Closure, redirect: Closure}>
     */
    public function getSignedInRequirements(): array
    {
        return $this->signedInRequirements ??= $this->coreSignedInRequirements();
    }

    /**
     * The redirect of the first requirement the user has not met, to call: a Livewire redirect returns nothing.
     */
    public function getUnmetSignedInRequirement(?Authenticatable $user): ?Closure
    {
        foreach ($this->getSignedInRequirements() as $requirement) {
            if ($requirement['check']($user, $this) === true) {
                return fn () => $requirement['redirect']($this);
            }
        }

        return null;
    }
}
