<?php

namespace Datalogix\Guardian\Tests\Feature;

use Illuminate\Support\Facades\File;

use function Orchestra\Testbench\Pest\defineEnvironment;

// A lang directory of each test's own: the skeleton's is shared by the processes of `--parallel`.
defineEnvironment(function ($app) {
    $app->useLangPath(sys_get_temp_dir().'/guardian-lang-'.bin2hex(random_bytes(8)));
});

afterEach(function () {
    File::deleteDirectory($this->app->langPath());
});

test('the published translations win over the bundled ones', function () {
    File::ensureDirectoryExists($this->app->langPath('vendor/guardian'));
    File::put($this->app->langPath('vendor/guardian/pt_BR.json'), json_encode(['Log in' => 'Acessar']));

    expect(__('Log in', [], 'pt_BR'))->toBe('Acessar');
    expect(__('Create account', [], 'pt_BR'))->toBe('Criar conta');
});
