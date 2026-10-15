<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Enums\Framework;

class FrameworkConfigurationException extends GuardianException
{
    public static function unknownFramework(mixed $value): static
    {
        $shown = is_scalar($value) || $value === null ? var_export($value, true) : get_debug_type($value);
        $frameworks = implode('], [', array_column(Framework::cases(), 'value'));

        return new static(
            "The [guardian.framework] config is [{$shown}], which is not a framework. ".
            "Use [{$frameworks}] or a case of ".Framework::class.'.'
        );
    }

    public static function dependencyMissing(string $framework, string $package): static
    {
        return new static(
            "The [{$framework}] framework integration requires the [{$package}] package, which is not installed. ".
            "Run [composer require {$package}], or pass your own route action to every feature you enable."
        );
    }

    public static function tallkitMissing(string $fortressId): static
    {
        return new static(
            "The [{$fortressId}] fortress renders the bundled Livewire views, which are built with datalogix/tallkit. ".
            'Run [composer require datalogix/tallkit], publish the views (--tag=guardian-views) '.
            "or give the fortress views and a layout of its own (->livewire(views: '...'), ->layout('...'))."
        );
    }

    public static function layoutsUnsupported(string $fortressId): static
    {
        return new static(
            "The [{$fortressId}] fortress sets layouts, which only the Livewire pages read: the Inertia pages ".
            'choose their own, in the components the fortress renders. Remove the layouts from it.'
        );
    }
}
