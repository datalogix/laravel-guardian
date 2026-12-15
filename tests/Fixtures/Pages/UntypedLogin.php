<?php

namespace Datalogix\Guardian\Tests\Fixtures\Pages;

use Datalogix\Guardian\Framework\Livewire\Pages\Login;

/**
 * Overrides mount() and submit() without return types, as Livewire components often do: the bundled page must allow it.
 */
class UntypedLogin extends Login
{
    public function mount()
    {
        parent::mount();

        $this->remember = true;
    }

    public function submit()
    {
        $this->identifier = trim($this->identifier);

        return parent::submit();
    }
}
