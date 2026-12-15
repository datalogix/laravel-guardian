<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Support\Registries\NamedConditions;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * The ways a user can log in to the fortress, so that removing one never leaves an account nobody can enter.
 */
trait HasLoginMethods
{
    protected NamedConditions $loginMethods;

    protected function initializeHasLoginMethods(): void
    {
        $this->loginMethods = new NamedConditions([
            // A user made by a plugin has a password nobody knows: only a reset tells it, unless the user
            // just confirmed with it.
            'password' => fn (Model $user): bool => $this->getLoginFeature()->isEnabled() && (
                $this->getForgotPasswordFeature()->isEnabled()
                || ($this->passwordConfirmationMethod() === 'password' && $user instanceof Authenticatable && $this->isCurrentUser($user))
            ),
        ]);
    }

    /**
     * The user can log in this way while `$when`, given the user and the fortress, is true.
     *
     * @param  Closure(Model, static): bool  $when
     */
    public function loginMethod(string $name, Closure $when): static
    {
        $this->loginMethods->put($name, $when);

        return $this;
    }

    public function withoutLoginMethod(string $name): static
    {
        $this->loginMethods->remove($name);

        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function loginMethodsFor(Model $user): array
    {
        return $this->loginMethods->passing($user, $this);
    }

    /**
     * Whether the user still has a way to log in besides those named, like before removing them.
     */
    public function canLoginWithout(Model $user, string ...$names): bool
    {
        return array_diff($this->loginMethodsFor($user), $names) !== [];
    }
}
