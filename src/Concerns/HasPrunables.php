<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Contracts\Prunable;

trait HasPrunables
{
    /**
     * @var array<string, array{0: Prunable|class-string<Prunable>, 1: Closure|null}>
     */
    protected array $prunables = [];

    /**
     * Run by `guardian:prune` (scheduled daily unless `guardian.prune.schedule` is false) while `$when` is true for a
     * fortress.
     *
     * @param  Prunable|class-string<Prunable>  $prunable  A class is made through the container.
     * @param  (Closure(static): bool)|null  $when
     */
    public function prunable(string $name, Prunable|string $prunable, ?Closure $when = null): static
    {
        $this->prunables[$name] = [$prunable, $when];

        return $this;
    }

    public function withoutPrunable(string $name): static
    {
        unset($this->prunables[$name]);

        return $this;
    }

    /**
     * Those this fortress uses: the others may not even have their tables.
     *
     * @return array<string, Prunable>
     */
    public function getPrunables(): array
    {
        $prunables = [];

        foreach ($this->prunables as $name => [$prunable, $when]) {
            if ($when === null || $when($this)) {
                $prunables[$name] = is_string($prunable) ? app($prunable) : $prunable;
            }
        }

        return $prunables;
    }
}
