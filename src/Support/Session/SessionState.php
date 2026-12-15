<?php

namespace Datalogix\Guardian\Support\Session;

use Illuminate\Support\Facades\Session;

class SessionState
{
    /**
     * Put with `started_at`, from which `getUnexpired()` counts the time to live.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function start(string $key, array $state = []): array
    {
        $state = [...$state, 'started_at' => now()->timestamp];

        $this->put($key, $state);

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function put(string $key, array $state): void
    {
        Session::put($key, $state);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(string $key): ?array
    {
        $value = Session::get($key);

        return is_array($value) ? $value : null;
    }

    /**
     * Forgets the state once expired. A `$timeoutSeconds` of `false`, `null` or 0 never expires; with one, a state
     * put without `start()` has no time to count from and is taken as expired.
     *
     * @return array<string, mixed>|null
     */
    public function getUnexpired(string $key, int|false|null $timeoutSeconds): ?array
    {
        $state = $this->get($key);

        if (! $state) {
            return null;
        }

        if ($this->isExpired($state, $timeoutSeconds)) {
            $this->forget($key);

            return null;
        }

        return $state;
    }

    public function forget(string $key): void
    {
        Session::forget($key);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    protected function isExpired(array $state, int|false|null $timeoutSeconds): bool
    {
        if (! is_int($timeoutSeconds) || $timeoutSeconds <= 0) {
            return false;
        }

        $startedAt = $state['started_at'] ?? null;

        if (! is_int($startedAt)) {
            return true;
        }

        return ($startedAt + $timeoutSeconds) < now()->timestamp;
    }
}
