<?php

namespace Datalogix\Guardian\Support;

use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;

/**
 * Scoped in the container: made again for each request, so a time zone set for one reader, like in a middleware,
 * never reaches the next request of a long-lived worker. One for every request is set when it is resolved, with
 * `callAfterResolving(HumanTime::class, ...)` in a service provider.
 */
class HumanTime
{
    protected ?Closure $timezoneResolver = null;

    /**
     * The time zone of whoever reads, like the one of a profile, asked on each `describe()`: `null`, in place of the
     * resolver or from it, keeps the one of the application, and so does an invalid one.
     *
     * @param  (Closure(): ?string)|null  $resolver
     */
    public function timezoneUsing(?Closure $resolver): static
    {
        $this->timezoneResolver = $resolver;

        return $this;
    }

    /**
     * Like "3 minutes ago" and "November 16, 2026 2:05 PM", in the locale of the application and the time zone of
     * `timezoneUsing()`; `null` for a blank value. A string is read by `Date::parse()`, which throws on one it can't
     * read.
     *
     * @return array{ago: string, at: string}|null
     */
    public function describe(DateTimeInterface|string|null $value): ?array
    {
        if (blank($value)) {
            return null;
        }

        $time = Date::parse($value)->locale(app()->getLocale());
        $timezone = $this->timezoneResolver instanceof Closure ? ($this->timezoneResolver)() : null;

        // One the profile keeps may be invalid: the time zone of the application stays.
        if (filled($timezone)) {
            $time = rescue(fn () => $time->setTimezone($timezone), $time, report: false);
        }

        return [
            'ago' => $time->diffForHumans(),
            'at' => $time->isoFormat('LLL'),
        ];
    }
}
