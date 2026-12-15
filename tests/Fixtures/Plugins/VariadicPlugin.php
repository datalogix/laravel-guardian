<?php

namespace Datalogix\Guardian\Tests\Fixtures\Plugins;

use Datalogix\Guardian\AbstractPlugin;

/**
 * A `configure()` taking any option.
 */
class VariadicPlugin extends AbstractPlugin
{
    /**
     * @var array<string, mixed>
     */
    public array $configured = [];

    public function getId(): string
    {
        return 'variadic';
    }

    public function configure(mixed ...$options): static
    {
        $this->configured = $options;

        return $this;
    }
}
