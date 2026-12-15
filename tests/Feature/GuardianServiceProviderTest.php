<?php

namespace Datalogix\Guardian\Tests\Feature;

use Closure;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\GuardianManager;
use Datalogix\Guardian\GuardianServiceProvider;
use Datalogix\Guardian\Listeners\ClearAccountLoginFailures;
use Datalogix\Guardian\Support\Requests\RequestOrigin;
use Datalogix\Guardian\Tests\Concerns\InspectsGuardianBoot;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(InspectsGuardianBoot::class);

defineEnvironment(function ($app) {
    // Once booted, as the test case takes the mark off: the tests act as a browser.
    $app->booted(fn () => $this->bootedOrigin = [RequestOrigin::ip(), RequestOrigin::userAgent()]);
});

test('guardian is bound to the guardian manager', function () {
    expect($this->app->make('guardian'))->toBeInstanceOf(GuardianManager::class);
    expect($this->app->make(GuardianManager::class))->toBe($this->app->make('guardian'));
});

test('the guardian manager is scoped', function () {
    $manager = $this->app->make('guardian');
    expect($this->app->make('guardian'))->toBe($manager);

    // A new request, or job, of a long-lived worker gets its own.
    $this->app->forgetScopedInstances();

    expect($this->app->make('guardian'))->not->toBe($manager);
});

test('the fortress registry is a singleton', function () {
    expect($this->app->make(FortressRegistry::class))->toBe($this->app->make(FortressRegistry::class));
});

test('the files are published to the application', function (string $tag, string $source, Closure $destination) {
    $paths = ServiceProvider::pathsToPublish(GuardianServiceProvider::class, $tag);

    expect(array_combine(array_map(realpath(...), array_keys($paths)), $paths))->toBe([realpath(dirname(__DIR__, 2).'/'.$source) => $destination($this->app)]);
})->with([
    'config' => ['guardian-config', 'config/guardian.php', fn (Application $app) => $app->configPath('guardian.php')],
    'translations' => ['guardian-lang', 'resources/lang', fn (Application $app) => $app->langPath('vendor/guardian')],
]);

test('pruning is not scheduled without anything to prune', function () {
    expect($this->scheduledCommands())->not->toContain('guardian:prune');
});

test('password changes are not listened to while no fortress limits accounts', function () {
    expect(Event::getRawListeners()[PasswordReset::class] ?? [])->not->toContain(ClearAccountLoginFailures::class);
});

test('the request made up for the console has no ip address or device', function () {
    expect($this->bootedOrigin)->toBe([null, null]);
});

test('a job queued from a fortress removed since runs with the default', function () {
    $context = Context::dehydrate();
    $context['hidden']['guardian.fortress'] = serialize('removed');

    Context::hydrate($context);

    expect(Guardian::getCurrentFortress()->getId())->toBe('default');
});
