<?php

namespace Datalogix\Guardian\Support;

final class AuthenticationFlowResult
{
    private function __construct(public readonly ?string $step) {}

    public static function authenticated(): self
    {
        return new self(null);
    }

    /**
     * Signing in stopped at the step of this name: the user is sent to its page.
     */
    public static function pending(string $step): self
    {
        return new self($step);
    }

    public function isAuthenticated(): bool
    {
        return $this->step === null;
    }

    public function isPending(string $step): bool
    {
        return $this->step === $step;
    }
}
