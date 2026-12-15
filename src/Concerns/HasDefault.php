<?php

namespace Datalogix\Guardian\Concerns;

use Closure;

trait HasDefault
{
    protected bool|Closure|null $defaultCondition = null;

    /**
     * @param  bool|(Closure(static): bool)  $when  Read once, when the fortress is registered.
     */
    public function default(bool|Closure $when = true): static
    {
        $this->defaultCondition = $when;

        return $this;
    }

    /**
     * Without `default()`, the fortress whose id is `default`.
     */
    public function isDefault(): bool
    {
        return (bool) value($this->defaultCondition ?? $this->id === 'default', $this);
    }
}
