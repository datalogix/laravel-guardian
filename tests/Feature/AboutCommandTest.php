<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;
use Illuminate\Support\Facades\Artisan;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->default()->domains(['app.test', 'www.app.test']),
        Fortress::make()->admin()->plugin(PingPlugin::make())->prunable('plans', RecordingPrunable::class),
    ]);
});

test('about lists the fortresses and their features', function () {
    Artisan::call('about', ['--only' => 'guardian', '--json' => true]);
    $about = json_decode(Artisan::output(), true)['guardian'];

    // The front-end is the one installed: Livewire, or Inertia without it.
    $framework = Guardian::getFortress('admin')->getFramework()->value;

    expect($about['fortress_default'])->toBe("guard web · {$framework} · app.test, www.app.test, / · default");
    expect($about['fortress_admin'])->toBe("guard web · {$framework} · /admin");
    expect($about['fortress_admin_plugins'])->toBe('ping');
    expect($about)->not->toHaveKey('fortress_default_plugins');
    // Only those turned on: basic() has the pages of registration and e-mail verification off.
    expect($about['fortress_admin_features'])->toBe('login, logout, forgot-password, reset-password, confirm-password, ping');
    expect($about['fortress_default_features'])->toBe('login, logout, forgot-password, reset-password, confirm-password');
    expect($about['pruning'])->toBe('scheduled daily');
    // Guardian has no migrations of its own, and these fortresses add none.
    expect($about['migrations'])->toBe('none in use');
    // Not required here: no warning.
    expect($about)->not->toHaveKey('fortress_default_e-mail_verification');
});
