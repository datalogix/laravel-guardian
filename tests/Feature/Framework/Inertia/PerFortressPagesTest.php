<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->inertia()->product()->default(),
        Fortress::make()->inertia(folder: 'Admin', pages: ['register' => 'Admin/Join'])->product('admin')->path('admin'),
    ]);
});

test('each fortress renders the components it asked for', function () {
    $this->assertInertiaPage($this->inertiaGet('/login'), 'Guardian/Login');
    $this->assertInertiaPage($this->inertiaGet('/admin/login'), 'Admin/Login');
    $this->assertInertiaPage($this->inertiaGet('/register'), 'Guardian/Register');
    $this->assertInertiaPage($this->inertiaGet('/admin/register'), 'Admin/Join');
});
