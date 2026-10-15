<?php

namespace Datalogix\Guardian\Exceptions;

class FeatureException extends GuardianException
{
    public static function duplicate(string $feature): static
    {
        return new static("The feature [{$feature}] has already been added to the fortress.");
    }

    public static function notRegistered(string $fortressId, string $feature): static
    {
        return new static("The fortress [{$fortressId}] has no feature [{$feature}]. Add it with `feature()`.");
    }

    public static function notASubclass(string $feature, string $replacement): static
    {
        return new static("The feature [{$replacement}] cannot replace [{$feature}]: it must extend it.");
    }

    public static function alreadyInUse(string $fortressId, string $feature): static
    {
        return new static("The feature [{$feature}] of the fortress [{$fortressId}] is already in use, so it can no longer be replaced. Call `replaceFeature()` before the presets and the methods that configure it.");
    }
}
