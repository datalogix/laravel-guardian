<?php

namespace Datalogix\Guardian\Exceptions\Concerns;

trait HasRateLimitedMessage
{
    protected static function withRateLimitedMessage(string $field, int $seconds, string $line = 'Too many attempts. Please try again in :seconds second.|Too many attempts. Please try again in :seconds seconds.'): static
    {
        $seconds = max(1, $seconds);

        return static::withMessages([
            $field => [trans_choice($line, $seconds, [
                'seconds' => $seconds,
                // For lines told in minutes, like `auth.throttle` in some language packs.
                'minutes' => static::minutesLeft($seconds),
            ])],
        ]);
    }

    protected static function minutesLeft(int $seconds): int
    {
        return max(1, (int) ceil($seconds / 60));
    }
}
