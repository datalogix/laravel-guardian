<?php

namespace Datalogix\Guardian\Concerns;

use Closure;

trait HasDefault
{
    protected bool|Closure|null $isDefault = null;

    public function default(bool|Closure $condition = true): static
    {
        $this->isDefault = $condition;

        return $this;
    }

    public function isDefault(): bool
    {
        return (bool) value($this->isDefault);
    }

    /**
     * For presets: what was chosen with default() wins, before or after them.
     */
    protected function defaultUnlessChosen(bool|Closure $condition): static
    {
        $this->isDefault ??= $condition;

        return $this;
    }
}
