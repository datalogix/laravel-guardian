<?php

namespace Datalogix\Guardian\Enums\Concerns;

use Datalogix\Guardian\Fortress;

/**
 * The defaults of a security event type, leaving `isSecurityEvent()`, `label()` and `lines()`: a method the contract
 * gains later comes with one here.
 */
trait HasSecurityEventDefaults
{
    use HasAccountEventDefaults;

    public function describe(array $details = []): string
    {
        return $this->label();
    }

    public function isNotifiedByDefault(): bool
    {
        return $this->isSecurityEvent();
    }

    public function isCausedByApplication(): bool
    {
        return false;
    }

    public function isRecoverableByPasswordReset(): bool
    {
        return false;
    }

    public function action(array $details, Fortress $fortress): ?array
    {
        return null;
    }
}
