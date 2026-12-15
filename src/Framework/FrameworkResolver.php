<?php

namespace Datalogix\Guardian\Framework;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;

class FrameworkResolver
{
    /**
     * @var array<string, FrameworkAdapter>
     */
    protected array $adapters = [];

    /**
     * In place of the adapter of the same front-end, like a subclass of the bundled one.
     */
    public function register(FrameworkAdapter $adapter): void
    {
        $this->adapters[$adapter->framework()->value] = $adapter;
    }

    /**
     * @throws FrameworkConfigurationException When no adapter is registered for the front-end, or, without
     *                                         `$framework`, when `guardian.framework` is not a front-end.
     */
    public function adapter(?Framework $framework = null): FrameworkAdapter
    {
        $framework ??= $this->configuredFramework();

        return $this->adapters[$framework->value]
            ?? throw FrameworkConfigurationException::noAdapter($framework);
    }

    /**
     * @template T of FrameworkAdapter
     *
     * @param  class-string<T>  $class
     * @return T
     */
    public function adapterOf(Framework $framework, string $class): FrameworkAdapter
    {
        // The registered one, which an application may have replaced, holds the pages and names added to it.
        $adapter = $this->adapters[$framework->value] ?? null;

        return $adapter instanceof $class ? $adapter : app($class);
    }

    /**
     * @throws FrameworkConfigurationException When `guardian.framework` is not a front-end.
     */
    public function configuredFramework(): Framework
    {
        $config = config('guardian.framework');

        $framework = $config instanceof Framework ? $config : (is_string($config) ? Framework::tryFrom($config) : null);

        return $framework ?? throw FrameworkConfigurationException::unknown($config);
    }
}
