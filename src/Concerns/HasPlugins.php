<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Contracts\Plugin;
use Datalogix\Guardian\Exceptions\PluginException;

trait HasPlugins
{
    /**
     * @var array<string, Plugin>
     */
    protected array $plugins = [];

    /**
     * @param  array<int, Plugin>  $plugins
     */
    public function plugins(array $plugins): static
    {
        foreach ($plugins as $plugin) {
            $this->plugin($plugin);
        }

        return $this;
    }

    public function plugin(Plugin $plugin): static
    {
        if (isset($this->plugins[$plugin->getId()])) {
            throw PluginException::duplicate($plugin->getId());
        }

        $this->plugins[$plugin->getId()] = $plugin;
        $plugin->register($this);

        return $this;
    }

    /**
     * @return array<string, Plugin>
     */
    public function getPlugins(): array
    {
        return $this->plugins;
    }

    /**
     * By ID, or by class: a subclass of it counts, so an application may extend a plugin.
     *
     * @template T of Plugin
     *
     * @param  class-string<T>|string  $plugin
     * @return ($plugin is class-string<T> ? T : Plugin)
     */
    public function getPlugin(string $plugin): Plugin
    {
        return $this->findPlugin($plugin) ?? throw PluginException::notRegistered($this->getId(), $plugin);
    }

    public function hasPlugin(string $plugin): bool
    {
        return $this->findPlugin($plugin) !== null;
    }

    protected function findPlugin(string $plugin): ?Plugin
    {
        if (isset($this->plugins[$plugin])) {
            return $this->plugins[$plugin];
        }

        foreach ($this->plugins as $registered) {
            if ($registered instanceof $plugin) {
                return $registered;
            }
        }

        return null;
    }

    public function bootPlugins(): void
    {
        foreach ($this->plugins as $plugin) {
            $plugin->boot($this);
        }
    }

    public function validatePlugins(): void
    {
        foreach ($this->plugins as $plugin) {
            $plugin->validate($this);
        }
    }
}
