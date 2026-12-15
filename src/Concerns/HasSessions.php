<?php

namespace Datalogix\Guardian\Concerns;

use BadMethodCallException;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

trait HasSessions
{
    /**
     * @var array<string, array{0: Closure|class-string, 1: Closure|null}>
     */
    protected array $sessionChecks = [];

    /**
     * @var array<string, Closure(static): ?string>
     */
    protected array $logoutWarnings = [];

    /**
     * Run by Guardian's `AuthenticateSession` middleware on each request of a logged-in user of an Eloquent model: a
     * session it returns false for is logged out. `$check` is a closure, or an invokable class made through the
     * container; `$when` runs it only while true.
     *
     * @param  (Closure(Model&Authenticatable, static): bool)|class-string  $check
     * @param  (Closure(static): bool)|null  $when
     */
    public function sessionCheck(string $name, Closure|string $check, ?Closure $when = null): static
    {
        $this->sessionChecks[$name] = [$check, $when];

        return $this;
    }

    public function withoutSessionCheck(string $name): static
    {
        unset($this->sessionChecks[$name]);

        return $this;
    }

    /**
     * Only those whose `$when` is true now, as closures.
     *
     * @return array<string, Closure>
     */
    public function getSessionChecks(): array
    {
        return $this->resolveSessionCallbacks($this->sessionChecks);
    }

    /**
     * On login, and after this session changes the password so it is not logged out, under the key Laravel's
     * AuthenticateSession reads for the guard: a password reset before the next request must still log it out.
     */
    public function storeSessionPasswordHash(Authenticatable $user): void
    {
        $passwordHash = $user->getAuthPassword();

        if (! $passwordHash) {
            return;
        }

        $guard = $this->auth();

        // A guard without hashPasswordForCookie() keeps the hash as it is, which Laravel's AuthenticateSession also
        // accepts.
        try {
            // __call too: a macro, which method_exists() misses; a guard without one throws BadMethodCallException.
            if (method_exists($guard, 'hashPasswordForCookie') || method_exists($guard, '__call')) {
                $passwordHash = $guard->hashPasswordForCookie($passwordHash);
            }
        } catch (BadMethodCallException) {
        }

        Session::put('password_hash_'.$this->getGuard(), $passwordHash);
    }

    /**
     * @param  array<string, array{0: Closure|class-string, 1: Closure|null}>  $callbacks
     * @return array<string, Closure>
     */
    protected function resolveSessionCallbacks(array $callbacks): array
    {
        $resolved = [];

        foreach ($callbacks as $name => [$callback, $when]) {
            if ($when === null || $when($this)) {
                $resolved[$name] = is_string($callback) ? fn (...$arguments) => app($callback)(...$arguments) : $callback;
            }
        }

        return $resolved;
    }

    /**
     * Told by `guardian:logout` after logging users out: `$warning` returns why the open sessions may last, or null.
     *
     * @param  Closure(static): ?string  $warning
     */
    public function logoutWarning(string $name, Closure $warning): static
    {
        $this->logoutWarnings[$name] = $warning;

        return $this;
    }

    public function withoutLogoutWarning(string $name): static
    {
        unset($this->logoutWarnings[$name]);

        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function getLogoutWarnings(): array
    {
        $warnings = array_values(array_filter(array_map(fn (Closure $warning) => $warning($this), $this->logoutWarnings)));

        // Those of the plugins still count, like tokens that stay valid, whether or not the sessions end.
        return $this->getSessionChecks() === []
            ? ['Nothing logs the open sessions out on their next request: they last until they expire.', ...$warnings]
            : $warnings;
    }
}
