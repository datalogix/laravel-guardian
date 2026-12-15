<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Layout;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Datalogix\Guardian\Guardian;
use ReflectionMethod;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->livewire()->product()->default()->layoutForPage('register', Layout::Split)]);
});

function layoutOf(string $page): string
{
    return (new ReflectionMethod($page, 'getLayout'))->invoke(new $page);
}

test('a page without a layout hint uses the simple layout', function () {
    expect(Guardian::getLayoutForPage('login'))->toBeNull();
    expect(layoutOf(Login::class))->toBe(Layout::Simple->value);
});

test('a page follows the layout hint of the fortress', function () {
    expect(layoutOf(Register::class))->toBe(Layout::Split->value);
});

test('the page props are computed once for the view and the layout', function () {
    $calls = 0;
    Guardian::getDefaultFortress()->pageProps('login', 'acme', function () use (&$calls): array {
        $calls++;

        return ['note' => 'acme'];
    });

    $this->get('/login')->assertOk();

    expect($calls)->toBe(1);
});
