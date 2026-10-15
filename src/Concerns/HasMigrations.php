<?php

namespace Datalogix\Guardian\Concerns;

use Closure;

trait HasMigrations
{
    /**
     * @var array<string, Closure|null>|null
     */
    protected ?array $migrations = null;

    /**
     * @return array<string, Closure>
     */
    protected function coreMigrations(): array
    {
        return [];
    }

    /**
     * Loaded while `$when` (given the fortress) is true for a fortress, so an application only gets the
     * tables and columns of the features it uses; all of them on rolling back.
     */
    public function migration(string $path, ?Closure $when = null): static
    {
        $this->migrations ??= $this->coreMigrations();
        $this->migrations[$path] = $when;

        return $this;
    }

    /**
     * @return array<string, bool> Path => whether this fortress uses it.
     */
    public function getMigrations(): array
    {
        $migrations = [];

        foreach ($this->migrations ??= $this->coreMigrations() as $path => $when) {
            $migrations[$path] = $when === null || (bool) $when($this);
        }

        return $migrations;
    }
}
