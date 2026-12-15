<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Datalogix\Guardian\AbstractAuthenticationStep;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Steps on AbstractAuthenticationStep, for the tests of what it does for its subclasses.
 */
trait BuildsAbstractAuthenticationSteps
{
    protected function step(?Authenticatable $user = null, ?Fortress $fortress = null): AbstractAuthenticationStep
    {
        return new class($fortress ?? Guardian::getDefaultFortress(), $user) extends AbstractAuthenticationStep
        {
            public bool $cleared = false;

            public function __construct(Fortress $fortress, protected ?Authenticatable $user)
            {
                parent::__construct($fortress);
            }

            public function isRequired(LoginAttempt $login): bool
            {
                return true;
            }

            public function getResponse(): string
            {
                return '';
            }

            public function hasPendingState(): bool
            {
                return true;
            }

            public function resolveUser(): ?Authenticatable
            {
                return $this->user;
            }

            public function clear(): void
            {
                $this->cleared = true;
            }

            public function key(string $suffix): string
            {
                return $this->sessionKey($suffix);
            }
        };
    }

    /**
     * A step leaving its pending state and its user to the defaults.
     */
    protected function stepWithDefaults(bool $required = true): AbstractAuthenticationStep
    {
        return new class(Guardian::getDefaultFortress(), $required) extends AbstractAuthenticationStep
        {
            public function __construct(Fortress $fortress, protected bool $required)
            {
                parent::__construct($fortress);
            }

            public function isRequired(LoginAttempt $login): bool
            {
                return $this->required;
            }

            public function getResponse(): string
            {
                return '';
            }

            public function clear(): void {}
        };
    }
}
