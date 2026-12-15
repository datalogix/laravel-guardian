<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Testing\Fixtures\UserWithoutEmailVerification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => []);
});

beforeEach(function () {
    $this->directory = sys_get_temp_dir().'/guardian-install-'.bin2hex(random_bytes(8));
    File::ensureDirectoryExists($this->directory.'/bootstrap');
    File::put($this->directory.'/bootstrap/providers.php', "<?php\n\nreturn [];\n");
    $this->app->useAppPath($this->directory.'/app');
    $this->app->useBootstrapPath($this->directory.'/bootstrap');
    $this->provider = $this->directory.'/app/Providers/GuardianServiceProvider.php';

    useNamespace('App\\');

    // Whichever front-ends this run has installed.
    useFrontEnds(installed: true);
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

function useFrontEnds(bool $installed): void
{
    foreach ([LivewireAdapter::class, InertiaAdapter::class] as $class) {
        $adapter = test()->partialMock($class, fn ($mock) => $mock->shouldReceive('isInstalled')->andReturn($installed));

        app(FrameworkResolver::class)->register($adapter);
    }
}

// Laravel finds it by the app path in composer.json, which this one isn't.
function useNamespace(string $namespace): void
{
    (fn () => $this->namespace = $namespace)->call(app());
}

function defineInertiaMiddleware(): void
{
    if (! class_exists('App\Http\Middleware\HandleInertiaRequests')) {
        eval('namespace App\Http\Middleware; class HandleInertiaRequests {}');
    }
}

test('it registers a fortress in a provider of the application', function () {
    $this->artisan('guardian:install', ['--preset' => 'basic', '--stack' => 'livewire'])->assertSuccessful();

    expect(File::get($this->provider))
        ->toContain('namespace App\Providers;')
        ->toContain('Fortress::make()->basic()->default()->livewire()')
        ->not->toContain('{{')
        ->not->toContain('HandleInertiaRequests');
    expect(token_get_all(File::get($this->provider), TOKEN_PARSE))->not->toBeEmpty();
    expect(File::get($this->directory.'/bootstrap/providers.php'))->toContain('App\Providers\GuardianServiceProvider::class');
});

test('it asks what is not given', function () {
    $this->artisan('guardian:install')
        ->expectsQuestion('What should the fortress have?', 'product')
        ->expectsQuestion('Which front-end does it use?', 'livewire')
        ->assertSuccessful();

    expect(File::get($this->provider))->toContain('->product()->default()->livewire()');
});

test('with Inertia, it adds the middleware and publishes the pages of the stack', function (string $stack) {
    defineInertiaMiddleware();
    $tags = [];
    Artisan::command('vendor:publish {--tag=*}', function () use (&$tags): void {
        $tags = $this->option('tag');
    });

    $this->artisan('guardian:install', ['--preset' => 'basic', '--stack' => $stack])->assertSuccessful();

    expect($tags)->toBe(["guardian-inertia-{$stack}"]);
    expect(File::get($this->provider))
        ->toContain('use App\Http\Middleware\HandleInertiaRequests;')
        ->toContain('->inertia()->middleware([HandleInertiaRequests::class])');
})->with(['vue', 'react']);

test('it warns about a user model that cannot verify the e-mail', function () {
    config(['auth.providers.users.model' => UserWithoutEmailVerification::class]);

    $this->artisan('guardian:install', ['--preset' => 'product', '--stack' => 'livewire'])
        ->expectsOutputToContain('Implement MustVerifyEmail')
        ->assertSuccessful();
});

test('it tells to register the provider by hand without the bootstrap file', function () {
    File::delete($this->directory.'/bootstrap/providers.php');

    $this->artisan('guardian:install', ['--preset' => 'basic', '--stack' => 'livewire'])
        ->expectsOutputToContain('to the providers of the application')
        ->assertSuccessful();
});

test('it writes nothing for an unknown option', function (array $options) {
    $this->artisan('guardian:install', $options)->expectsOutputToContain('[other] is not a')->assertFailed();

    expect($this->provider)->not->toBeFile();
})->with([
    'preset' => [['--preset' => 'other']],
    'stack' => [['--preset' => 'basic', '--stack' => 'other']],
]);

test('it writes nothing without the package of the front-end', function (string $stack, string $package) {
    useFrontEnds(installed: false);

    $this->artisan('guardian:install', ['--preset' => 'basic', '--stack' => $stack])
        ->expectsOutputToContain("composer require {$package}")
        ->assertFailed();

    expect($this->provider)->not->toBeFile();
})->with([['livewire', 'livewire/livewire'], ['vue', 'inertiajs/inertia-laravel']]);

test('it writes nothing before Inertia is set up', function () {
    useNamespace('Acme\\');

    $this->artisan('guardian:install', ['--preset' => 'basic', '--stack' => 'vue'])
        ->expectsOutputToContain('Set Inertia up first')
        ->assertFailed();

    expect($this->provider)->not->toBeFile();
});

test('it keeps a provider that exists', function () {
    File::ensureDirectoryExists(dirname($this->provider));
    File::put($this->provider, 'mine');

    $this->artisan('guardian:install', ['--preset' => 'basic', '--stack' => 'livewire'])->assertFailed();

    expect(File::get($this->provider))->toBe('mine');
});
