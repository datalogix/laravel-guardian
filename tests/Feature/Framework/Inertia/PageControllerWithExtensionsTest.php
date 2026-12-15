<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->inertia()->product()->default()
            ->slot('login.after', 'acme', inertia: 'AcmeButtons')
            ->slot('login.after', 'livewire-only', livewire: 'only-for-livewire')
            ->slot('register.fields', 'phone', inertia: 'RegisterPhone')
            ->pageProps('login', 'acme', fn (): array => ['acme' => true, 'registerUrl' => 'https://acme.test/join']),
    ]);
});

test('the page gets its name and its slots', function () {
    $this->assertInertiaPage($this->inertiaGet('/login'), 'Guardian/Login', [
        'guardianPage' => 'login',
        'slots' => ['login.after' => ['AcmeButtons']],
    ]);
});

test('the register page gets the slot of its fields', function () {
    $this->assertInertiaPage($this->inertiaGet('/register'), 'Guardian/Register', [
        'slots' => ['register.fields' => ['RegisterPhone']],
    ]);
});

test('page props are added and win over those of the page', function () {
    $this->assertInertiaPage($this->inertiaGet('/login'), 'Guardian/Login', [
        'acme' => true,
        'registerUrl' => 'https://acme.test/join',
    ]);
});
