<?php

namespace Datalogix\Guardian\Support;

class Pruning
{
    public static function isScheduled(): bool
    {
        return config('guardian.prune.schedule') !== false;
    }
}
