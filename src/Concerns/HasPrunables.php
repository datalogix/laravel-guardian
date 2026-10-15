<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Contracts\Prunable;

trait HasPrunables
{
    /**
     * @var array<string, array{0: Prunable|class-string<Prunable>, 1: Closure|null}>|null
     */
    protected ?array $prunables = null;

    /**
     * @return array<string, array{0: class-string<Prunable>, 1: Closure}>
     */
    protected function corePrunables(): array
    {
        return [];
    }

    /**
     * Run by `guardian:prune`, which is scheduled daily while `$when` (given the fortress) is true for a fortress.
     *
     * @param  Prunable|class-string<Prunable>  $prunable  A class is made through the container.
     */
    public function prunable(string $name, Prunable|string $prunable, ?Closure $when = null): static
    {
        $this->prunables ??= $this->corePrunables();
        $this->prunables[$name] = [$prunable, $when];

        return $this;
    }

    public function withoutPrunable(string $name): static
    {
        $this->prunables ??= $this->corePrunables();

        unset($this->prunables[$name]);

        return $this;
    }

    /**
     * @return array<string, Prunable>
     */
    public function getPrunables(): array
    {
        $prunables = [];

        foreach ($this->prunables ??= $this->corePrunables() as $name => [$prunable]) {
            $prunables[$name] = is_string($prunable) ? app($prunable) : $prunable;
        }

        return $prunables;
    }

    /**
     * Whether something of this fortress needs pruning: the command is scheduled then.
     */
    public function hasAnythingToPrune(): bool
    {
        foreach ($this->prunables ??= $this->corePrunables() as [, $when]) {
            if ($when === null || $when($this)) {
                return true;
            }
        }

        return false;
    }
}
