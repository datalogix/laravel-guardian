<?php

namespace Datalogix\Guardian\Tests\Fixtures\Livewire;

use Livewire\Component;

/**
 * A component of a logged-in page of the application.
 */
class Panel extends Component
{
    public int $pings = 0;

    public function ping(): void
    {
        $this->pings++;
    }

    public function render(): string
    {
        return '<div>pings: {{ $pings }}</div>';
    }
}
