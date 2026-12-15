<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Framework\Inertia\PageTranslations;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Support\Plugins\RegistersPluginFiles;
use Datalogix\Guardian\Tests\Concerns\FakesRunningInConsole;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\ServiceProvider;

uses(FakesRunningInConsole::class);

beforeEach(function () {
    $this->argv = $_SERVER['argv'];
    // The real path: the view finder resolves the symlinks of its hints, like /var -> /private/var on macOS.
    $this->resources = realpath(sys_get_temp_dir()).'/guardian-plugin-'.uniqid();
    mkdir($this->resources.'/views/blade', recursive: true);
    mkdir($this->resources.'/views/tallkit');
    mkdir($this->resources.'/views/shared');
    mkdir($this->resources.'/js/vue', recursive: true);
    mkdir($this->resources.'/js/react');
    file_put_contents($this->resources.'/lines.json', json_encode(['Plans']));
});

afterEach(function () {
    $_SERVER['argv'] = $this->argv;
    (new Filesystem)->deleteDirectory($this->resources);
    // Static, and kept by Laravel between tests: what the anonymous provider publishes would add up.
    ServiceProvider::$publishes = [];
    ServiceProvider::$publishGroups = [];
});

function pluginFilesProvider(): ServiceProvider
{
    return new class(app()) extends ServiceProvider
    {
        use RegistersPluginFiles {
            publishMigrations as public;
            loadMigrationsForAllMigrationsCommands as public;
            registerPageFiles as public;
            registerPluginFiles as public;
        }
    };
}

test('the migrations are loaded while rolling back', function () {
    $_SERVER['argv'] = ['artisan', 'migrate:rollback'];

    pluginFilesProvider()->loadMigrationsForAllMigrationsCommands(['/plugin/database/migrations']);

    expect($this->app->make('migrator')->paths())->toContain('/plugin/database/migrations');
});

test('the migrations are not loaded while refreshing', function () {
    // It migrates again right after: every migration loaded would create the tables of features nobody uses.
    $_SERVER['argv'] = ['artisan', 'migrate:refresh'];

    pluginFilesProvider()->loadMigrationsForAllMigrationsCommands(['/plugin/database/migrations']);

    expect($this->app->make('migrator')->paths())->not->toContain('/plugin/database/migrations');
});

test('the migrations are not loaded otherwise or when guardian does not load them', function () {
    $_SERVER['argv'] = ['artisan', 'migrate'];
    pluginFilesProvider()->loadMigrationsForAllMigrationsCommands(['/plugin/migrate']);

    $_SERVER['argv'] = ['artisan', 'migrate:rollback'];
    config(['guardian.migrations' => false]);
    pluginFilesProvider()->loadMigrationsForAllMigrationsCommands(['/plugin/published']);

    expect($this->app->make('migrator')->paths())
        ->not->toContain('/plugin/migrate')
        ->not->toContain('/plugin/published');
});

test('the migrations are not loaded outside the console', function () {
    $this->runningInConsole(false);
    $_SERVER['argv'] = ['artisan', 'migrate:rollback'];

    pluginFilesProvider()->loadMigrationsForAllMigrationsCommands(['/plugin/database/migrations']);

    expect($this->app->make('migrator')->paths())->not->toContain('/plugin/database/migrations');
});

test('the pages are registered and published under the tags of guardian', function () {
    $provider = pluginFilesProvider();
    $provider->registerPageFiles($this->resources);

    // Those of tallkit when it is installed (as in its CI job), in plain Blade otherwise, and those used either way.
    [$viewSet, $otherViewSet] = LivewireAdapter::usesTallkit() ? ['tallkit', 'blade'] : ['blade', 'tallkit'];
    expect($this->app['view']->getFinder()->getHints()['guardian'])
        ->toContain($this->resources.'/views/'.$viewSet)
        ->toContain($this->resources.'/views/shared')
        ->not->toContain($this->resources.'/views/'.$otherViewSet)
        ->and(ServiceProvider::pathsToPublish($provider::class, 'guardian-views'))->toBe([
            $this->resources.'/views/'.$viewSet => resource_path('views/vendor/guardian'),
            $this->resources.'/views/shared' => resource_path('views/vendor/guardian'),
        ])
        ->and(ServiceProvider::pathsToPublish($provider::class, 'guardian-inertia-vue'))
        ->toBe([$this->resources.'/js/vue' => resource_path('js/pages/Guardian')])
        ->and(ServiceProvider::pathsToPublish($provider::class, 'guardian-inertia-react'))
        ->toBe([$this->resources.'/js/react' => resource_path('js/pages/Guardian')]);

    app()->setLocale('pt_BR');
    Lang::addLines(['*.Plans' => 'Planos'], 'pt_BR');

    expect(app(PageTranslations::class)->all()['Plans'])->toBe('Planos');
});

test('the files of a plugin are registered by the layout of its package', function () {
    $root = dirname($this->resources).'/guardian-package-'.uniqid();
    mkdir($root.'/config', recursive: true);
    file_put_contents($root.'/config/guardian-plans.php', '<?php return ["trial" => 14];');
    mkdir($root.'/database/migrations', recursive: true);
    mkdir($root.'/resources/lang', recursive: true);
    file_put_contents($root.'/resources/lang/pt_BR.json', json_encode(['Plans' => 'Planos']));
    rename($this->resources.'/views', $root.'/resources/views');
    $_SERVER['argv'] = ['artisan', 'migrate:rollback'];

    try {
        $provider = pluginFilesProvider();
        $provider->registerPluginFiles('guardian-plans', $root);

        // The config at once, for the other providers; the rest once the provider boots.
        expect(config('guardian-plans.trial'))->toBe(14)
            ->and(ServiceProvider::pathsToPublish($provider::class, 'guardian-plans-config'))->toBe([$root.'/config/guardian-plans.php' => config_path('guardian-plans.php')])
            ->and(ServiceProvider::pathsToPublish($provider::class, 'guardian-migrations'))->toBe([]);

        $provider->callBootingCallbacks();

        expect(ServiceProvider::pathsToPublish($provider::class, 'guardian-migrations'))->toBe([$root.'/database/migrations' => database_path('migrations')])
            ->and($this->app->make('migrator')->paths())->toContain($root.'/database/migrations')
            ->and(ServiceProvider::pathsToPublish($provider::class, 'guardian-plans-lang'))->toBe([$root.'/resources/lang' => lang_path('vendor/guardian-plans')])
            ->and(ServiceProvider::pathsToPublish($provider::class, 'guardian-views'))->not->toBe([])
            ->and(__('Plans', [], 'pt_BR'))->toBe('Planos');
    } finally {
        (new Filesystem)->deleteDirectory($root);
    }
});

test('a package without those files registers none', function () {
    $provider = pluginFilesProvider();
    $provider->registerPluginFiles('guardian-plans', $this->resources.'/missing');
    $provider->callBootingCallbacks();

    expect(config('guardian-plans'))->toBeNull()
        ->and(ServiceProvider::pathsToPublish($provider::class))->toBe([]);
});
