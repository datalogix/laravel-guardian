<?php

namespace Datalogix\Guardian\Concerns;

use Closure;

trait HasSessionFingerprints
{
    /**
     * @var array<string, array{0: Closure|class-string, 1: Closure|null}>|null
     */
    protected ?array $sessionFingerprints = null;

    /**
     * @return array<string, array{0: Closure|class-string, 1: Closure|null}>
     */
    protected function coreSessionFingerprints(): array
    {
        return [];
    }

    /**
     * Kept in the session on sign-in: when it changes, the other sessions of the user are signed out.
     * `$fingerprint` gets the user and the fortress, and returns what to compare (only its HMAC is kept),
     * or null for nothing to keep anybody out. `$when` gets the fortress: without it, nothing is kept.
     *
     * @param  Closure|class-string  $fingerprint  A closure, or an invokable class made through the container.
     */
    public function sessionFingerprint(string $name, Closure|string $fingerprint, ?Closure $when = null): static
    {
        $this->sessionFingerprints ??= $this->coreSessionFingerprints();
        $this->sessionFingerprints[$name] = [$fingerprint, $when];

        return $this;
    }

    public function withoutSessionFingerprint(string $name): static
    {
        $this->sessionFingerprints ??= $this->coreSessionFingerprints();

        unset($this->sessionFingerprints[$name]);

        return $this;
    }

    /**
     * Those this fortress keeps.
     *
     * @return array<string, Closure>
     */
    public function getSessionFingerprints(): array
    {
        $this->sessionFingerprints ??= $this->coreSessionFingerprints();

        $fingerprints = [];

        foreach ($this->sessionFingerprints as $name => [$fingerprint, $when]) {
            if ($when !== null && ! $when($this)) {
                continue;
            }

            $fingerprints[$name] = is_string($fingerprint)
                ? fn (...$arguments) => app($fingerprint)(...$arguments)
                : $fingerprint;
        }

        return $fingerprints;
    }
}
