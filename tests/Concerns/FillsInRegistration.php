<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * The Livewire registration page with every field of the bundled form filled in.
 */
trait FillsInRegistration
{
    protected function filledInRegistration(): Testable
    {
        return Livewire::test(Register::class)
            ->set('name', 'New User')
            ->set('identifier', 'new@example.com')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!');
    }
}
