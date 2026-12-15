<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Features\Feature;

class FeatureConfigurationException extends ConfigurationException
{
    public static function duplicate(string $fortressId, string $feature): self
    {
        return new self("The fortress [{$fortressId}] already has the feature [{$feature}]: add each feature once.");
    }

    public static function unknown(string $fortressId, string $feature): self
    {
        return new self("The fortress [{$fortressId}] has no feature [{$feature}]. Add it with `feature()`.");
    }

    public static function duplicatePage(string $fortressId, string $page, string $feature, string $otherFeature): self
    {
        return new self("The features [{$feature}] and [{$otherFeature}] of the fortress [{$fortressId}] both show the page [{$page}]: each page has one feature.");
    }

    public static function extendsCore(string $fortressId, string $feature, string $core): self
    {
        return new self("The feature [{$feature}] of the fortress [{$fortressId}] extends the core feature [{$core}]: use `replaceFeature({$core}::class, {$feature}::class)` instead of adding it.");
    }

    public static function replacedBeforeAdded(string $fortressId, string $feature, string $replacement): self
    {
        return new self("The fortress [{$fortressId}] replaces the feature [{$feature}] with [{$replacement}], so it cannot be added as an instance of [{$feature}]: add an instance of the replacement, or its class.");
    }

    public static function aliasIsSlug(string $fortressId, string $page, string $alias): self
    {
        return new self("The alias [{$alias}] of the page [{$page}] of the fortress [{$fortressId}] is its own path: give another one.");
    }

    public static function notASubclass(string $fortressId, string $feature, string $replacement): self
    {
        return new self("The feature [{$replacement}] cannot replace [{$feature}] in the fortress [{$fortressId}]: it must extend it.");
    }

    public static function notAFeature(string $fortressId, string $class): self
    {
        return new self("The class [{$class}] given to the fortress [{$fortressId}] is not a feature: it must extend [".Feature::class.'].');
    }
}
