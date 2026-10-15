<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Exceptions\PluginException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\GuardianManager;
use Datalogix\Guardian\Tests\Fixtures\Plugins\ExtendedRecordingPlugin;
use Datalogix\Guardian\Tests\Fixtures\Plugins\RecordingPlugin;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Contracts\Config\Repository;
use RuntimeException;

class PluginsTest extends TestCase
{
    protected function tearDown(): void
    {
        Fortress::flushMacros();
        GuardianManager::flushMacros();

        parent::tearDown();
    }

    public function test_make_passes_named_arguments_and_resolves_services_from_the_container(): void
    {
        $plugin = RecordingPlugin::make(option: 'value');

        $this->assertSame('value', $plugin->option);
        $this->assertSame('recording', $plugin->getId());
        $this->assertInstanceOf(Repository::class, $plugin->config);
    }

    public function test_plugins_are_found_by_id_and_by_class(): void
    {
        $plugin = RecordingPlugin::make();
        $fortress = Fortress::make()->id('app')->plugins([$plugin]);

        $this->assertSame($plugin, $fortress->getPlugin('recording'));
        $this->assertSame($plugin, $fortress->getPlugin(RecordingPlugin::class));
        $this->assertTrue($fortress->hasPlugin(RecordingPlugin::class));
        $this->assertFalse($fortress->hasPlugin('missing'));
        $this->assertSame(['recording' => $plugin], $fortress->getPlugins());
    }

    public function test_a_subclass_counts_as_the_plugin_it_extends(): void
    {
        $plugin = ExtendedRecordingPlugin::make();
        $fortress = Fortress::make()->id('app')->plugin($plugin);

        $this->assertSame($plugin, $fortress->getPlugin(RecordingPlugin::class));
    }

    public function test_two_plugins_with_the_same_id_fail(): void
    {
        $this->expectException(PluginException::class);
        $this->expectExceptionMessage(PluginException::duplicate('recording')->getMessage());

        Fortress::make()->id('app')->plugins([RecordingPlugin::make(), ExtendedRecordingPlugin::make()]);
    }

    public function test_a_missing_plugin_fails(): void
    {
        $this->expectException(PluginException::class);
        $this->expectExceptionMessage(PluginException::notRegistered('app', RecordingPlugin::class)->getMessage());

        Fortress::make()->id('app')->getPlugin(RecordingPlugin::class);
    }

    public function test_plugins_register_when_added_and_validate_with_the_registry(): void
    {
        $plugin = RecordingPlugin::make();
        $registry = new FortressRegistry;
        $fortress = Fortress::make()->basic()->plugin($plugin);

        $this->assertSame([['register', 'default']], $plugin->calls);

        $registry->register($fortress);
        $registry->validate();

        $this->assertSame([['register', 'default'], ['validate', 'default']], $plugin->calls);
    }

    public function test_plugins_boot_before_the_callbacks_of_the_fortress(): void
    {
        $plugin = RecordingPlugin::make();
        $fortress = Fortress::make()->id('app')->plugin($plugin)
            ->bootUsing(fn () => $plugin->calls[] = ['callback', 'app']);

        $fortress->boot();

        $this->assertSame([['register', 'app'], ['boot', 'app'], ['callback', 'app']], $plugin->calls);
    }

    public function test_get_returns_the_plugin_of_the_current_fortress(): void
    {
        $default = RecordingPlugin::make();
        $other = RecordingPlugin::make();

        Guardian::getDefaultFortress()->plugin($default);
        Guardian::registerFortress($fortress = Fortress::make()->id('other')->plugin($other));

        $this->assertSame($default, RecordingPlugin::get());

        Guardian::setCurrentFortress($fortress);

        $this->assertSame($other, RecordingPlugin::get());
    }

    public function test_the_fortress_and_the_manager_are_macroable(): void
    {
        Fortress::macro('greeting', fn () => "fortress {$this->getId()}");
        GuardianManager::macro('shout', fn (string $text) => strtoupper($text));

        $this->assertSame('fortress default', Guardian::greeting());
        $this->assertSame('HELLO', Guardian::shout('hello'));
    }

    public function test_a_macro_of_the_manager_wins_over_the_fortress(): void
    {
        Fortress::macro('name', fn () => throw new RuntimeException('forwarded'));
        GuardianManager::macro('name', fn () => 'manager');

        $this->assertSame('manager', Guardian::name());
    }
}
