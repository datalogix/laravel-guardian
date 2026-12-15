<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Contracts\AuthenticationStep;
use Datalogix\Guardian\Exceptions\AuthenticationStepConfigurationException;
use Datalogix\Guardian\Support\Flow\AuthenticationStepInstances;
use Datalogix\Guardian\Support\Registries\OrderedItems;
use LogicException;

trait HasAuthenticationSteps
{
    /**
     * In the order they are checked.
     *
     * @var OrderedItems<AuthenticationStep|class-string<AuthenticationStep>>
     */
    protected OrderedItems $authenticationSteps;

    protected int|false $authenticationStepTimeoutSeconds = 900;

    protected function initializeHasAuthenticationSteps(): void
    {
        $this->authenticationSteps = new OrderedItems(
            [],
            fn (string $name, string $position): AuthenticationStepConfigurationException => AuthenticationStepConfigurationException::unknownPosition($this->idForMessages(), $name, $position),
        );
    }

    /**
     * A step of the same name is replaced where it is, unless `before` or `after` moves it. A class is made through
     * the container, with this fortress, once per request; an instance is kept as given. Every fortress of the same
     * guard must have the same steps, in the same order: logged in to one, a user is logged in to all of them.
     *
     * @param  AuthenticationStep|class-string<AuthenticationStep>  $step
     *
     * @throws AuthenticationStepConfigurationException When placed next to a step the fortress never had.
     * @throws LogicException When given both `$before` and `$after`, or placed next to itself.
     */
    public function authenticationStep(string $name, AuthenticationStep|string $step, ?string $before = null, ?string $after = null): static
    {
        $this->authenticationSteps->place($name, $step, $before, $after);

        return $this;
    }

    /**
     * How long, in seconds, a login may wait on its steps before it starts over; `false` for ever.
     *
     * @throws AuthenticationStepConfigurationException When below 1.
     */
    public function authenticationStepTimeoutSeconds(int|false $seconds): static
    {
        if ($seconds !== false && $seconds < 1) {
            throw AuthenticationStepConfigurationException::invalidTimeout($this->idForMessages(), $seconds);
        }

        $this->authenticationStepTimeoutSeconds = $seconds;

        return $this;
    }

    public function withoutAuthenticationStep(string $name): static
    {
        $this->authenticationSteps->remove($name);

        return $this;
    }

    /**
     * @return array<string, AuthenticationStep>
     */
    public function getAuthenticationSteps(): array
    {
        $instances = app(AuthenticationStepInstances::class);
        $steps = [];

        foreach ($this->authenticationSteps->all() as $name => $step) {
            $steps[$name] = is_string($step) ? $instances->resolve($this, $name, $step) : $step;
        }

        return $steps;
    }

    /**
     * @throws AuthenticationStepConfigurationException When the fortress has no such step.
     */
    public function getAuthenticationStep(string $name): AuthenticationStep
    {
        return $this->getAuthenticationSteps()[$name] ?? throw AuthenticationStepConfigurationException::unknown($this->idForMessages(), $name);
    }

    public function hasAuthenticationStep(string $name): bool
    {
        return array_key_exists($name, $this->authenticationSteps->all());
    }
}
