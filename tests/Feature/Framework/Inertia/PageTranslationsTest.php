<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Closure;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Framework\Inertia\Controllers\LoginController;
use Datalogix\Guardian\Framework\Inertia\PageTranslations;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Translation\FileLoader;
use Inertia\OnceProp;

beforeEach(function () {
    // The files and folders a test made, removed after it.
    $this->temporaryPaths = [];
});

afterEach(function () {
    foreach (array_reverse($this->temporaryPaths) as $path) {
        is_dir($path) ? rmdir($path) : unlink($path);
    }
});

function linesFile(string $contents): string
{
    $file = tempnam(sys_get_temp_dir(), 'lines');
    file_put_contents($file, $contents);

    test()->temporaryPaths = [...test()->temporaryPaths, $file];

    return $file;
}

function requireOnceProps(): void
{
    if (! class_exists(OnceProp::class)) {
        test()->markTestSkipped('Once props need a newer inertia-laravel 2.x or 3.x.');
    }
}

/**
 * The version of `$locale` before and after a deploy rewrites `{$file}.json` in a folder the loader reads with `$add`.
 *
 * @return array{0: string, 1: string}
 */
function versionsAcrossARewrite(string $locale, string $file, Closure $add): array
{
    $directory = sys_get_temp_dir().'/guardian-lang-'.uniqid();
    mkdir($directory);
    $path = "{$directory}/{$file}.json";
    file_put_contents($path, json_encode(['Log in' => 'Acessar']));
    test()->temporaryPaths = [...test()->temporaryPaths, $directory, $path];
    $add(app('translator')->getLoader(), $directory);

    $before = app(PageTranslations::class)->version($locale);

    // Within the same second the time stays, so the size tells the files apart.
    file_put_contents($path, json_encode(['Log in' => 'Entrar na conta']));
    clearstatcache();
    app()->forgetInstance(PageTranslations::class);

    return [$before, app(PageTranslations::class)->version($locale)];
}

function translationsKey(string $locale): string
{
    return "guardian.translations.{$locale}.".app(PageTranslations::class)->version($locale);
}

test('the pages get their lines in the language of the request', function () {
    app()->setLocale('pt_BR');

    $translations = $this->inertiaGet('/login')->json('props.translations');

    expect($translations['Log in'])->toBe('Entrar');
    expect($translations['Confirm new password'])->toBe('Confirmar nova senha');
});

test('nothing is sent for a language whose lines stay the same', function () {
    app()->setLocale('en');

    expect($this->inertiaGet('/login')->json('props.translations'))->toBe([]);
});

test('the lines the application translates itself win', function () {
    app()->setLocale('pt_BR');
    Lang::addLines(['*.Log in' => 'Acessar'], 'pt_BR');

    expect($this->inertiaGet('/login')->json('props.translations')['Log in'])->toBe('Acessar');
});

test('a language the application adds is followed', function () {
    app()->setLocale('es');
    Lang::addLines(['*.Log in' => 'Iniciar sesión'], 'es');

    expect($this->inertiaGet('/login')->json('props.translations'))->toBe(['Log in' => 'Iniciar sesión']);
});

test('only the lines the pages show are sent', function () {
    app()->setLocale('pt_BR');

    $translations = $this->inertiaGet('/login')->json('props.translations');

    expect($translations)->toHaveKey('Log in');
    // A line of the e-mails, which no page shows.
    expect($translations)->not->toHaveKey('The password of your account was just changed.');
});

test('a browser that has the lines of a language does not get them again', function () {
    requireOnceProps();
    app()->setLocale('pt_BR');

    $first = $this->inertiaGet('/login');
    expect($first->json('onceProps'))->toHaveKey(translationsKey('pt_BR'));

    $again = $this->get('/login', ['X-Inertia' => 'true', 'X-Inertia-Except-Once-Props' => translationsKey('pt_BR')]);

    expect($again->json('props'))->not->toHaveKey('translations');
});

test('a browser switching language gets the lines of the new one', function () {
    requireOnceProps();
    app()->setLocale('es');
    Lang::addLines(['*.Log in' => 'Iniciar sesión'], 'es');

    $response = $this->get('/login', ['X-Inertia' => 'true', 'X-Inertia-Except-Once-Props' => translationsKey('pt_BR')]);

    expect($response->json('props.translations'))->toBe(['Log in' => 'Iniciar sesión']);
});

test('a browser with the lines of a previous deploy gets them again', function () {
    requireOnceProps();
    app()->setLocale('pt_BR');
    $previous = translationsKey('pt_BR');
    $directory = $this->temporaryPaths[] = sys_get_temp_dir().'/guardian-lang-'.uniqid();
    mkdir($directory);
    file_put_contents($this->temporaryPaths[] = "{$directory}/pt_BR.json", json_encode(['Log in' => 'Acessar']));

    // The application's translations, as a deploy changes them.
    app('translator')->getLoader()->addJsonPath($directory);
    app()->forgetInstance(PageTranslations::class);

    expect(translationsKey('pt_BR'))->not->toBe($previous);

    $response = $this->get('/login', ['X-Inertia' => 'true', 'X-Inertia-Except-Once-Props' => $previous]);

    expect($response->json('props.translations')['Log in'])->toBe('Acessar');
});

test('the version changes with the lines of the pages', function () {
    $translations = app(PageTranslations::class);
    $version = $translations->version('pt_BR');

    expect($translations->version('pt_BR'))->toBe($version);
    expect($translations->version('es'))->not->toBe($version);

    $translations->addLines(['Plans']);

    expect($translations->version('pt_BR'))->not->toBe($version);
});

test('the version changes with a translation file a deploy rewrites', function (string $locale, string $file) {
    [$before, $after] = versionsAcrossARewrite($locale, $file, fn (FileLoader $loader, string $directory) => $loader->addJsonPath($directory));

    expect($after)->not->toBe($before);
})->with([
    'of the language' => ['pt_BR', 'pt_BR'],
    'of the fallback language' => ['es', 'en'],
]);

test('the version changes with a translation file of a lang path', function () {
    // A lang path keeps its JSON lines at its root, beside the folders of the PHP ones.
    [$before, $after] = versionsAcrossARewrite('pt_BR', 'pt_BR', fn (FileLoader $loader, string $directory) => $loader->addPath($directory));

    expect($after)->not->toBe($before);
});

test('without once props every page gets the lines', function () {
    // What early Inertia 2.x releases do, as they have no once props.
    app()->setLocale('pt_BR');
    $request = Request::create('/login', 'GET', server: ['HTTP_X_INERTIA' => 'true']);
    $controller = new class extends LoginController
    {
        protected function supportsOnceProps(): bool
        {
            return false;
        }
    };

    $page = $controller($request)->toResponse($request)->getData(true);

    expect($page['props']['translations']['Log in'])->toBe('Entrar');
    expect($page['onceProps'] ?? [])->toBe([]);
});

test('a line that names a group of translations is left out', function () {
    app()->setLocale('pt_BR');
    Guardian::registerPageLines(['validation']);

    expect($this->inertiaGet('/login')->json('props.translations'))->not->toHaveKey('validation');
});

test('an application adds the lines of the pages it edits', function () {
    app()->setLocale('pt_BR');
    // The language's lang files load first, as in an application.
    __('Log in');
    Lang::addLines(['*.Welcome back' => 'Bem-vindo de volta'], 'pt_BR');
    Guardian::registerPageLines(['Welcome back']);

    $translations = $this->inertiaGet('/login')->json('props.translations');

    expect($translations['Welcome back'])->toBe('Bem-vindo de volta');
    expect($translations['Log in'])->toBe('Entrar');
});

test('a plugin adds the lines of its pages from a file', function () {
    app()->setLocale('pt_BR');
    __('Log in');
    Lang::addLines(['*.Plans' => 'Planos'], 'pt_BR');
    Guardian::registerPageLines(linesFile(json_encode(['Plans'])));

    $translations = $this->inertiaGet('/login')->json('props.translations');

    expect($translations['Plans'])->toBe('Planos');
    expect($translations['Log in'])->toBe('Entrar');
});

test('lines that are not a file fail on registering', function () {
    expect(fn () => app(PageTranslations::class)->addLines('/missing/lines.json'))
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::missingLinesFile('/missing/lines.json')->getMessage());
});

test('lines that are not a list of strings fail', function () {
    $file = linesFile('{"Log in": "Entrar"}');
    app(PageTranslations::class)->addLines($file);

    expect(fn () => app(PageTranslations::class)->all())
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::invalidLinesFile($file)->getMessage());
});

test('lines that are not valid JSON fail', function () {
    $file = linesFile('["a",');
    app(PageTranslations::class)->addLines($file);

    expect(fn () => app(PageTranslations::class)->all())
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::invalidLinesFile($file)->getMessage());
});
