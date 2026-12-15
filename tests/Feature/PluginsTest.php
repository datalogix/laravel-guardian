<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Contracts\Plugin;
use Datalogix\Guardian\Exceptions\PluginConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\GuardianManager;
use Datalogix\Guardian\Tests\Fixtures\Plugins\ConfigurablePlugin;
use Datalogix\Guardian\Tests\Fixtures\Plugins\ExtendedRecordingPlugin;
use Datalogix\Guardian\Tests\Fixtures\Plugins\RecordingPlugin;
use Datalogix\Guardian\Tests\Fixtures\Plugins\VariadicPlugin;
use Illuminate\Contracts\Config\Repository;

afterEach(function () {
    Fortress::flushMacros();
    GuardianManager::flushMacros();
});

test('make passes named arguments and resolves services from the container', function () {
    $plugin = RecordingPlugin::make(option: 'value');

    expect($plugin->option)->toBe('value');
    expect($plugin->getId())->toBe('recording');
    expect($plugin->config)->toBeInstanceOf(Repository::class);
});

test('make refuses positional arguments the container would drop', function () {
    expect(fn (): RecordingPlugin => RecordingPlugin::make('value'))
        ->toThrow(PluginConfigurationException::class, PluginConfigurationException::positionalArguments(RecordingPlugin::class)->getMessage());
});

test('the options of make go to configure once the plugin is added', function () {
    $plugin = ConfigurablePlugin::make(trial: true, pageRouteSlug: 'pong');

    expect($plugin->trial)->toBeFalse();
    expect($plugin->config)->toBeInstanceOf(Repository::class);

    $fortress = Fortress::make()->id('app')->plugin($plugin);

    expect($plugin->steps)->toBe(['setUp', 'configure']);
    expect($plugin->trial)->toBeTrue();
    expect($plugin->getFortress())->toBe($fortress);
    expect($plugin->getPingFeature()->isEnabled())->toBeTrue();
    expect($plugin->getPingFeature()->getRouteSlug())->toBe('/pong');
});

test('without options configure is not called', function () {
    $plugin = ConfigurablePlugin::make();
    Fortress::make()->id('app')->plugin($plugin);

    expect($plugin->steps)->toBe(['setUp']);
    expect($plugin->getPingFeature()->isEnabled())->toBeFalse();
});

test('a page is turned off whatever else its options give', function () {
    $plugin = ConfigurablePlugin::make(page: true);
    Fortress::make()->id('app')->plugin($plugin);

    expect($plugin->getPingFeature()->isEnabled())->toBeTrue();

    $plugin->configure(page: false, pageRouteSlug: 'pong');

    expect($plugin->getPingFeature()->isEnabled())->toBeFalse();

    $plugin->configure(trial: true);

    expect($plugin->getPingFeature()->isEnabled())->toBeFalse();
});

test('make refuses an option neither the constructor nor configure takes', function () {
    expect(fn (): ConfigurablePlugin => ConfigurablePlugin::make(trail: true))
        ->toThrow(PluginConfigurationException::class, PluginConfigurationException::unknownOptions(ConfigurablePlugin::class, ['trail'])->getMessage());
    expect(fn (): RecordingPlugin => RecordingPlugin::make(trial: true))
        ->toThrow(PluginConfigurationException::class, PluginConfigurationException::unknownOptions(RecordingPlugin::class, ['trial'])->getMessage());
});

test('a variadic configure takes any option', function () {
    $plugin = VariadicPlugin::make(anything: 1);
    Fortress::make()->id('app')->plugin($plugin);

    expect($plugin->configured)->toBe(['anything' => 1]);
});

test('a plugin is enabled in the fortresses that have it on', function () {
    $off = Fortress::make()->id('off')->plugin(ConfigurablePlugin::make());
    $on = Fortress::make()->id('on')->plugin(ConfigurablePlugin::make(page: true));
    $without = Fortress::make()->id('without');

    expect(ConfigurablePlugin::tryFor($on))->toBe($on->getPlugin(ConfigurablePlugin::class));
    expect(ConfigurablePlugin::tryFor($without))->toBeNull();
    expect(ConfigurablePlugin::enabledFor($on))->toBeTrue();
    expect(ConfigurablePlugin::enabledFor($off))->toBeFalse();
    expect(ConfigurablePlugin::enabledFor($without))->toBeFalse();
    expect(RecordingPlugin::enabledFor(Fortress::make()->id('recording')->plugin(RecordingPlugin::make())))->toBeTrue();
});

test('a plugin is enabled anywhere when a fortress registered has it on', function () {
    expect(ConfigurablePlugin::enabledAnywhere())->toBeFalse();

    $this->app->instance(FortressRegistry::class, $registry = new FortressRegistry);
    $registry->register(Fortress::make()->id('off')->plugin(ConfigurablePlugin::make()));

    expect(ConfigurablePlugin::enabledAnywhere())->toBeFalse();

    $registry->register(Fortress::make()->id('on')->path('on')->plugin(ConfigurablePlugin::make(page: true)));

    expect(ConfigurablePlugin::enabledAnywhere())->toBeTrue();
});

test('plugins are found by id and by class', function () {
    $plugin = RecordingPlugin::make();
    $fortress = Fortress::make()->id('app')->plugins([$plugin]);

    expect($fortress->getPlugin('recording'))->toBe($plugin);
    expect($fortress->getPlugin(RecordingPlugin::class))->toBe($plugin);
    expect($fortress->hasPlugin(RecordingPlugin::class))->toBeTrue();
    expect($fortress->hasPlugin('missing'))->toBeFalse();
    expect($fortress->getPlugins())->toBe(['recording' => $plugin]);
});

test('a subclass counts as the plugin it extends', function () {
    $plugin = ExtendedRecordingPlugin::make();
    $fortress = Fortress::make()->id('app')->plugin($plugin);

    expect($fortress->getPlugin(RecordingPlugin::class))->toBe($plugin);
});

test('two plugins with the same id fail', function () {
    $second = ExtendedRecordingPlugin::make();

    expect(fn (): Fortress => Fortress::make()->id('app')->plugins([RecordingPlugin::make(), $second]))
        ->toThrow(PluginConfigurationException::class, PluginConfigurationException::duplicate('app', 'recording')->getMessage());
    expect($second->calls)->toBe([]);
});

test('a missing plugin fails', function () {
    expect(fn (): Plugin => Fortress::make()->id('app')->getPlugin(RecordingPlugin::class))
        ->toThrow(PluginConfigurationException::class, PluginConfigurationException::unknown('app', RecordingPlugin::class)->getMessage());
});

test('plugins register when added and validate with the registry', function () {
    $plugin = RecordingPlugin::make();
    $registry = new FortressRegistry;
    $fortress = Fortress::make()->basic()->plugin($plugin);

    expect($plugin->calls)->toBe([['register', 'default']]);

    $registry->register($fortress);
    $registry->validate();

    expect($plugin->calls)->toBe([['register', 'default'], ['validate', 'default']]);
});

test('the fortress and the manager are macroable', function () {
    Fortress::macro('greeting', fn (): string => "fortress {$this->getId()}");
    GuardianManager::macro('shout', fn (string $text): string => strtoupper($text));

    expect(Guardian::greeting())->toBe('fortress default');
    expect(Guardian::shout('hello'))->toBe('HELLO');
});
