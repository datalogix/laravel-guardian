<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Framework\Livewire\Layout;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Illuminate\Support\ServiceProvider;
use TALLKit\TALLKitServiceProvider;

/**
 * The views Guardian ships instead of the bare fixtures.
 */
trait RendersBundledViews
{
    protected function usesFixtureViews(): bool
    {
        return false;
    }
}

uses(RendersBundledViews::class);

pest()->group('livewire');

function bundledViews(): string
{
    return dirname(__DIR__, 4).'/src/Framework/Livewire/resources/views';
}

/**
 * The views are registered at boot, with the set tallkit being installed picks.
 */
function skipWithTallkitInstalled(): void
{
    if (class_exists(TALLKitServiceProvider::class)) {
        test()->markTestSkipped('datalogix/tallkit is installed.');
    }
}

test('without tallkit they are in plain blade', function () {
    skipWithTallkitInstalled();

    expect(LivewireAdapter::bundledViewPaths(bundledViews()))->toBe([bundledViews().'/blade', bundledViews().'/shared'])
        ->and(realpath(view()->getFinder()->find('guardian::login')))->toBe(realpath(bundledViews().'/blade/login.blade.php'))
        ->and(realpath(view()->getFinder()->find('guardian::components.slot')))->toBe(realpath(bundledViews().'/shared/components/slot.blade.php'))
        ->and(realpath(view()->getFinder()->find(Layout::Split->value)))->toBe(realpath(bundledViews().'/blade/layouts/split.blade.php'));
});

test('with tallkit they are built with it', function () {
    LivewireAdapter::useTallkit(true);

    expect(LivewireAdapter::bundledViewPaths(bundledViews()))->toBe([bundledViews().'/tallkit', bundledViews().'/shared']);
});

test('without a choice the set is picked by whether tallkit is installed', function () {
    LivewireAdapter::useTallkit(null);

    expect(LivewireAdapter::usesTallkit())->toBe(class_exists(TALLKitServiceProvider::class));
});

test('a folder a plugin does not have is left out', function () {
    expect(LivewireAdapter::bundledViewPaths(bundledViews().'/missing'))->toBe([]);
});

test('the views published are those used', function () {
    skipWithTallkitInstalled();

    $paths = ServiceProvider::pathsToPublish(null, 'guardian-views');
    $published = array_keys($paths);

    expect($published)->toContain(bundledViews().'/blade')
        ->toContain(bundledViews().'/shared')
        ->not->toContain(bundledViews().'/tallkit')
        // Those both sets use go to the same folder as the others.
        ->and(array_values(array_unique($paths)))->toBe([resource_path('views/vendor/guardian')]);
});
