<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Plugins\DashboardPlugin;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(DashboardPlugin::make())
        ->plugin(PingPlugin::make())->authenticatedPage('ping', 'Ping', order: 5, isDangerous: true)]);
});

test('the pages are those the fortress has in order', function () {
    $links = Guardian::getAuthenticatedPages();

    expect(array_column($links, 'page'))->toBe(['ping', 'dashboard']);
    expect($links[1]['url'])->toBe(url('/dashboard'));
    expect(array_column($links, 'isDangerous'))->toBe([true, false]);
});

test('the labels are translated', function () {
    app('translator')->addLines(['*.Dashboard' => 'Painel'], 'pt_BR');
    app()->setLocale('pt_BR');

    expect(Guardian::getAuthenticatedPages()[1]['label'])->toBe('Painel');
});

test('the core adds nothing above an authenticated page', function () {
    $this->actingAs($this->createUser());

    $content = $this->get('/dashboard')->assertOk()->getContent();

    // Only the root element of the page and the markers Livewire puts around the empty slots.
    expect($content)->toMatch('/guardian test layout: simple\s*<div wire:snapshot[^>]*>(?:\s|<!--\[if (?:END)?BLOCK\]><!\[endif\]-->)*guardian test page: dashboard/');
})->group('livewire');
