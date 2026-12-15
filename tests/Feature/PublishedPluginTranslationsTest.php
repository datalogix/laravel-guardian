<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Testing\Concerns\ChecksPublishedTranslations;
use Datalogix\Guardian\Tests\Fixtures\Plugins\TranslatingPluginServiceProvider;
use Illuminate\Support\Facades\File;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(ChecksPublishedTranslations::class);

defineEnvironment(function ($app) {
    // A lang directory of each test's own: the skeleton's is shared by the processes of `--parallel`.
    $app->useLangPath(sys_get_temp_dir().'/guardian-lang-'.bin2hex(random_bytes(8)));

    // After the package providers, like one more of them.
    $app->register(TranslatingPluginServiceProvider::class);
});

afterEach(function () {
    File::deleteDirectory($this->app->langPath());
});

test('a plugin translating a line of guardian wins over guardian', function () {
    expect(__('Log in', [], 'pt_BR'))->toBe('Entrar pelo plugin');
});

test('the published translations of guardian win over those of a plugin', function () {
    File::ensureDirectoryExists($this->app->langPath('vendor/guardian'));
    File::put($this->app->langPath('vendor/guardian/pt_BR.json'), json_encode(['Log in' => 'Acessar']));

    expect(__('Log in', [], 'pt_BR'))->toBe('Acessar');
});

test('the translations of the application win over the published ones and those of a plugin', function () {
    File::ensureDirectoryExists($this->app->langPath('vendor/guardian'));
    File::put($this->app->langPath('vendor/guardian/pt_BR.json'), json_encode(['Log in' => 'Acessar']));
    File::put($this->app->langPath('pt_BR.json'), json_encode(['Log in' => 'Fazer login']));

    expect(__('Log in', [], 'pt_BR'))->toBe('Fazer login');
});

test('the published translations of a plugin win over its bundled ones', function () {
    $this->assertPublishedTranslationsWin('guardian-translating', dirname(__DIR__).'/Fixtures/Plugins/lang');

    expect($this->app->langPath('vendor/guardian-translating'))->not->toBeDirectory();
});
