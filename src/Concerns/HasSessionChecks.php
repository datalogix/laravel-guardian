<?php

namespace Datalogix\Guardian\Concerns;

use Closure;

trait HasSessionChecks
{
    /**
     * @var array<string, array{0: Closure|class-string, 1: Closure|null}>|null
     */
    protected ?array $sessionChecks = null;

    /**
     * @var array<string, Closure>|null
     */
    protected ?array $signOutWarnings = null;

    /**
     * @return array<string, array{0: Closure|class-string, 1: Closure|null}>
     */
    protected function coreSessionChecks(): array
    {
        return [];
    }

    /**
     * @return array<string, Closure>
     */
    protected function coreSignOutWarnings(): array
    {
        return [];
    }

    /**
     * Run by Guardian's AuthenticateSession middleware on each request of a signed-in user: a session it
     * returns false for is signed out. `$check` gets the user and the fortress. `$when` gets the fortress, to
     * run it only while true.
     *
     * @param  Closure|class-string  $check  A closure, or an invokable class made through the container.
     */
    public function sessionCheck(string $name, Closure|string $check, ?Closure $when = null): static
    {
        $this->sessionChecks ??= $this->coreSessionChecks();
        $this->sessionChecks[$name] = [$check, $when];

        return $this;
    }

    public function withoutSessionCheck(string $name): static
    {
        $this->sessionChecks ??= $this->coreSessionChecks();

        unset($this->sessionChecks[$name]);

        return $this;
    }

    /**
     * Those this fortress runs.
     *
     * @return array<string, Closure>
     */
    public function getSessionChecks(): array
    {
        $this->sessionChecks ??= $this->coreSessionChecks();

        $checks = [];

        foreach ($this->sessionChecks as $name => [$check, $when]) {
            if ($when !== null && ! $when($this)) {
                continue;
            }

            $checks[$name] = is_string($check)
                ? fn (...$arguments) => app($check)(...$arguments)
                : $check;
        }

        return $checks;
    }

    /**
     * Told by `guardian:sign-out` after signing users out: `$warning` gets the fortress and returns why the
     * open sessions may last, or null.
     */
    public function signOutWarning(string $name, Closure $warning): static
    {
        $this->signOutWarnings ??= $this->coreSignOutWarnings();
        $this->signOutWarnings[$name] = $warning;

        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function getSignOutWarnings(): array
    {
        $this->signOutWarnings ??= $this->coreSignOutWarnings();

        if ($this->getSessionChecks() === []) {
            return ['Nothing signs the open sessions out on their next request: they last until they expire.'];
        }

        return array_values(array_filter(array_map(fn (Closure $warning) => $warning($this), $this->signOutWarnings)));
    }
}
