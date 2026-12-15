<?php

namespace Datalogix\Guardian\Actions\Concerns;

use Closure;
use Illuminate\Support\Timebox;

trait UsesTimebox
{
    /**
     * Takes at least `auth.timebox_duration`, like Laravel's own guards, so the time does not tell what happened.
     *
     * @template TReturn
     *
     * @param  Closure(Timebox): TReturn  $callback
     * @return TReturn
     */
    protected function timeboxed(Closure $callback): mixed
    {
        return app(Timebox::class)->call($callback, (int) config('auth.timebox_duration', 200000));
    }
}
