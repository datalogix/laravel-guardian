<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Plugins\RecordingPrunable;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;

class AboutCommandTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()->default(),
            Fortress::make()->admin()->plugin(PingPlugin::make())->prunable('plans', RecordingPrunable::class),
        ];
    }

    public function test_about_lists_the_fortresses_and_their_features(): void
    {
        Artisan::call('about', ['--only' => 'guardian', '--json' => true]);
        $about = json_decode(Artisan::output(), true)['guardian'];

        $this->assertSame('guard web · livewire · /admin', $about['fortress_admin']);
        $this->assertSame('ping', $about['fortress_admin_plugins']);
        $this->assertStringContainsString('ping', $about['fortress_admin_features']);
        $this->assertStringNotContainsString('ping', $about['fortress_default_features']);
        $this->assertSame('scheduled daily', $about['pruning']);
        // No plugin tells the users here: the row says so, without the colour of the terminal.
        $this->assertSame('recorded, nothing tells the users', $about['fortress_default_security_events']);
    }
}
