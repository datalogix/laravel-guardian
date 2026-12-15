<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\Plugins\RecordingPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->plugin(RecordingPlugin::make()),
        Fortress::make()->id('other')->plugin(RecordingPlugin::make()),
    ]);
});

test('get returns the plugin of the current fortress', function () {
    $default = Guardian::getDefaultFortress()->getPlugin(RecordingPlugin::class);
    $fortress = Guardian::getFortress('other');
    $other = $fortress->getPlugin(RecordingPlugin::class);

    expect(RecordingPlugin::get())->toBe($default);

    Guardian::setCurrentFortress($fortress);

    expect(RecordingPlugin::get())->toBe($other);
});

test('for returns the plugin of the given fortress', function () {
    $default = Guardian::getDefaultFortress()->getPlugin(RecordingPlugin::class);
    $fortress = Guardian::getFortress('other');
    $other = $fortress->getPlugin(RecordingPlugin::class);

    expect(RecordingPlugin::for($fortress))->toBe($other);
    expect(RecordingPlugin::for(Guardian::getDefaultFortress()))->toBe($default);
});
