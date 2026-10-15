<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Contracts\AuthenticationStep;
use Datalogix\Guardian\Exceptions\AuthenticationStepException;
use Datalogix\Guardian\Support\SignIn;

trait HasAuthenticationSteps
{
    /**
     * In the order they are checked.
     *
     * @var array<string, AuthenticationStep|class-string<AuthenticationStep>>|null
     */
    protected ?array $authenticationSteps = null;

    /**
     * @var array<int, Closure(SignIn): void>
     */
    protected array $beforeSignInCallbacks = [];

    /**
     * @var array<int, Closure(SignIn): void>
     */
    protected array $afterSignInCallbacks = [];

    /**
     * @var array<string, Closure(SignIn): array<string, mixed>>
     */
    protected array $signInDetails = [];

    /**
     * @return array<string, class-string<AuthenticationStep>>
     */
    protected function coreAuthenticationSteps(): array
    {
        return [];
    }

    /**
     * A step of the same name is replaced where it is, unless `before` or `after` moves it.
     * A class is made through the container, with this fortress.
     *
     * @param  AuthenticationStep|class-string<AuthenticationStep>  $step
     */
    public function authenticationStep(string $name, AuthenticationStep|string $step, ?string $before = null, ?string $after = null): static
    {
        $this->authenticationSteps ??= $this->coreAuthenticationSteps();

        $position = $before ?? $after;

        if ($position === null) {
            $this->authenticationSteps[$name] = $step;

            return $this;
        }

        if ($position === $name || ! array_key_exists($position, $this->authenticationSteps)) {
            throw AuthenticationStepException::unknownPosition($this->getId(), $name, $position);
        }

        unset($this->authenticationSteps[$name]);

        $offset = array_search($position, array_keys($this->authenticationSteps), true) + ($before === null ? 1 : 0);

        $this->authenticationSteps = array_slice($this->authenticationSteps, 0, $offset, true)
            + [$name => $step]
            + array_slice($this->authenticationSteps, $offset, null, true);

        return $this;
    }

    public function withoutAuthenticationStep(string $name): static
    {
        $this->authenticationSteps ??= $this->coreAuthenticationSteps();

        unset($this->authenticationSteps[$name]);

        return $this;
    }

    /**
     * @return array<string, AuthenticationStep>
     */
    public function getAuthenticationSteps(): array
    {
        $this->authenticationSteps ??= $this->coreAuthenticationSteps();

        foreach ($this->authenticationSteps as $name => $step) {
            if (is_string($step)) {
                $this->authenticationSteps[$name] = app($step, ['fortress' => $this]);
            }
        }

        return $this->authenticationSteps;
    }

    public function getAuthenticationStep(string $name): AuthenticationStep
    {
        return $this->getAuthenticationSteps()[$name] ?? throw AuthenticationStepException::unknown($this->getId(), $name);
    }

    public function hasAuthenticationStep(string $name): bool
    {
        return array_key_exists($name, $this->getAuthenticationSteps());
    }

    /**
     * Once every step is passed, before the user is signed in: an exception keeps them out.
     *
     * @param  Closure(SignIn): void  $callback
     */
    public function beforeSignIn(Closure $callback): static
    {
        $this->beforeSignInCallbacks[] = $callback;

        return $this;
    }

    /**
     * Once the user is signed in and the session regenerated.
     *
     * @param  Closure(SignIn): void  $callback
     */
    public function afterSignIn(Closure $callback): static
    {
        $this->afterSignInCallbacks[] = $callback;

        return $this;
    }

    /**
     * Details recorded with the sign-in in the account events, like whether it came from a new device: `$details`
     * runs once the user is signed in, before the event is recorded. One of the same name takes the place of the first.
     *
     * @param  Closure(SignIn): array<string, mixed>  $details
     */
    public function signInDetails(string $name, Closure $details): static
    {
        $this->signInDetails[$name] = $details;

        return $this;
    }

    /**
     * @return array<string, Closure(SignIn): array<string, mixed>>
     */
    public function getSignInDetails(): array
    {
        return $this->signInDetails;
    }

    /**
     * @return array<int, Closure(SignIn): void>
     */
    public function getBeforeSignInCallbacks(): array
    {
        return $this->beforeSignInCallbacks;
    }

    /**
     * @return array<int, Closure(SignIn): void>
     */
    public function getAfterSignInCallbacks(): array
    {
        return $this->afterSignInCallbacks;
    }
}
