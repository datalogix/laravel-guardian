<?php

namespace Datalogix\Guardian\Tests\Feature\Framework;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Framework\Inertia\InertiaServiceProvider;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use ReflectionMethod;

// Outside the Inertia folder and its group: it also runs without inertia-laravel installed.
/**
 * Where the tag publishes the folder of Guardian ending with `$from`.
 */
function publishedTo(string $tag, string $from): string
{
    $paths = ServiceProvider::pathsToPublish(InertiaServiceProvider::class, $tag);
    $sources = array_values(array_filter(array_keys($paths), fn (string $path): bool => str_ends_with($path, "Framework/Inertia/{$from}")));

    expect($sources)->toHaveCount(1, "{$tag} publishes {$from} once.");

    return $paths[$sources[0]];
}

test('the adapter is registered in the framework resolver', function () {
    $adapter = app(FrameworkResolver::class)->adapter(Framework::Inertia);

    expect($adapter)->toBeInstanceOf(InertiaAdapter::class);
    expect(app(InertiaAdapter::class))->toBe($adapter);
});

test('the vue pages are published', function () {
    expect(publishedTo('guardian-inertia-vue', 'resources/js/vue'))->toEndWith('js/pages/Guardian');
});

test('the react pages are published', function () {
    expect(publishedTo('guardian-inertia-react', 'resources/js/react'))->toEndWith('js/pages/Guardian');
});

test('the vue and react pages publish to the same directory', function () {
    expect(publishedTo('guardian-inertia-react', 'resources/js/react'))->toBe(publishedTo('guardian-inertia-vue', 'resources/js/vue'));
});

test('what the vue and react pages share is published with their components', function () {
    foreach (['guardian-inertia-vue', 'guardian-inertia-react'] as $tag) {
        expect(publishedTo($tag, 'resources/js/shared'))->toEndWith('js/pages/Guardian/components');
    }
});

test('every bundled page has a vue and a react component', function () {
    $method = new ReflectionMethod(InertiaAdapter::class, 'bundledPages');
    $pages = $method->invoke(app(InertiaAdapter::class));

    expect($pages)->not->toBeEmpty();

    $base = dirname($method->getFileName()).'/resources/js';

    foreach (array_keys($pages) as $page) {
        $name = Str::after(app(InertiaAdapter::class)->componentFor($page), 'Guardian/');

        expect("{$base}/vue/{$name}.vue")->toBeFile("Missing Vue page for [{$page}].");
        expect("{$base}/react/{$name}.tsx")->toBeFile("Missing React page for [{$page}].");
    }
});

test('the vue and react pages have the same components', function () {
    $base = dirname((new ReflectionMethod(InertiaAdapter::class, 'bundledPages'))->getFileName()).'/resources/js';
    $names = fn (string $pattern, string $extension): array => array_map(fn (string $file): string => basename($file, $extension), glob("{$base}/{$pattern}"));

    expect($names('vue/components/*.vue', '.vue'))->not->toBeEmpty();
    expect($names('react/components/*.tsx', '.tsx'))->toEqualCanonicalizing($names('vue/components/*.vue', '.vue'));
    expect($names('react/components/*.ts', '.ts'))->toEqualCanonicalizing($names('vue/components/*.ts', '.ts'));
});

test('the shared modules of the pages exist', function () {
    $base = dirname((new ReflectionMethod(InertiaAdapter::class, 'bundledPages'))->getFileName()).'/resources/js';

    foreach (['types', 'mask', 'translator', 'focus', 'status'] as $module) {
        expect("{$base}/shared/{$module}.ts")->toBeFile();
    }
});
