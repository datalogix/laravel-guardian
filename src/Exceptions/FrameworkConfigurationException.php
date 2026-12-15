<?php

namespace Datalogix\Guardian\Exceptions;

use Datalogix\Guardian\Enums\Framework;

class FrameworkConfigurationException extends ConfigurationException
{
    public static function unknown(mixed $value): self
    {
        $shown = is_scalar($value) || $value === null ? var_export($value, true) : get_debug_type($value);
        $frameworks = self::listOf(array_column(Framework::cases(), 'value'));

        return new self(
            "The `guardian.framework` config is [{$shown}], which is not a framework. "
            ."Use {$frameworks} or a case of [".Framework::class.'].'
        );
    }

    public static function noAdapter(Framework $framework): self
    {
        return new self(
            "No adapter has been registered for the [{$framework->value}] framework: "
            .'register one with `app(FrameworkResolver::class)->register()`.'
        );
    }

    public static function unknownPage(Framework $framework, string $page): self
    {
        return new self("The [{$framework->value}] framework has no page [{$page}]: add it with `addPages()` of its adapter.");
    }

    public static function missingDependency(Framework $framework, string $package): self
    {
        return new self(
            "The [{$framework->value}] framework integration requires the [{$package}] package, which is not installed. "
            ."Run `composer require {$package}`, or pass your own route action to every feature you enable."
        );
    }

    public static function layoutsUnsupported(string $fortressId): self
    {
        return new self(
            "The fortress [{$fortressId}] sets layouts, which only the Livewire pages read: the Inertia pages "
            .'choose their own, in the components the fortress renders. Remove the layouts from it.'
        );
    }

    public static function missingLinesFile(string $file): self
    {
        return new self("The lines file of the Inertia pages [{$file}] does not exist: give the path of a JSON list of lines.");
    }

    public static function invalidLinesFile(string $file): self
    {
        return new self("The lines file of the Inertia pages [{$file}] is not a JSON list of strings, like `[\"Log in\", \"Email\"]`.");
    }

    public static function persistentMiddlewareTooLate(string $fortressId): self
    {
        return new self(
            "The fortress [{$fortressId}] is already registered: its persistent middleware has been handed to the front-end. "
            ."Add persistent middleware before, in the fortress's chain or in a plugin's `register()`."
        );
    }
}
