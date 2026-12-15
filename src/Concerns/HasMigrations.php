<?php

namespace Datalogix\Guardian\Concerns;

use Closure;

trait HasMigrations
{
    /**
     * @var array<string, Closure|null>
     */
    protected array $migrations = [];

    /**
     * Loaded while `$when` is true for a fortress, so an application only gets the tables and columns of the features
     * it uses; all of them for `migrate:rollback`, `migrate:reset` and `migrate:status`.
     *
     * @param  (Closure(static): bool)|null  $when
     */
    public function migration(string $path, ?Closure $when = null): static
    {
        $this->migrations[static::migrationPath($path)] = $when;

        return $this;
    }

    public function withoutMigration(string $path): static
    {
        unset($this->migrations[static::migrationPath($path)]);

        return $this;
    }

    /**
     * The real path, so `__DIR__.'/../...'` and the `__FILE__` of the migration name the same one.
     */
    public static function migrationPath(string $path): string
    {
        return realpath($path) ?: $path;
    }

    /**
     * @return array<string, bool> Path => whether this fortress uses it.
     */
    public function getMigrations(): array
    {
        $migrations = [];

        foreach ($this->migrations as $path => $when) {
            $migrations[$path] = $when === null || (bool) $when($this);
        }

        return $migrations;
    }
}
