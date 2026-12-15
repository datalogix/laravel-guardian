<?php

namespace Datalogix\Guardian\Support\Flow;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Support\Responsable;

readonly class PostAuthenticationFlowResult
{
    private function __construct(public ?string $step, private ?Fortress $fortress) {}

    public static function authenticated(): self
    {
        return new self(null, null);
    }

    /**
     * Logging in stopped at the step of this name, in `$fortress` (without it, the fortress of the request, or else the
     * default one): the user is sent to its page.
     */
    public static function pending(string $step, ?Fortress $fortress = null): self
    {
        // Kept from now on: the flow may run for another fortress than the one of the request.
        return new self($step, $fortress ?? Guardian::getCurrentOrDefaultFortress());
    }

    public function isAuthenticated(): bool
    {
        return $this->step === null;
    }

    public function isPending(string $step): bool
    {
        return $this->step === $step;
    }

    /**
     * `$authenticatedResponse` once logged in, else the response of the step the login waits on, in the fortress it
     * waits in; a class is made through the container.
     *
     * @return Responsable
     */
    public function toResponse(string|Responsable $authenticatedResponse): mixed
    {
        // Only a pending result has a fortress.
        $response = $this->fortress?->getAuthenticationStep((string) $this->step)->getResponse() ?? $authenticatedResponse;

        return $response instanceof Responsable ? $response : app($response);
    }
}
