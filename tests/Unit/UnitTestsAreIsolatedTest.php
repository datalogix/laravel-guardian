<?php

namespace Datalogix\Guardian\Tests\Unit;

use Datalogix\Guardian\Testing\TestCase;
use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;
use Orchestra\Testbench\TestCase as ApplicationTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

// A test that needs the Laravel application belongs in tests/Feature, so this suite stays fast and free of framework state.

/**
 * Whether the class is, or extends, a test case that boots the application.
 */
function bootsTheApplication(string $class): bool
{
    foreach ([ApplicationTestCase::class, LaravelTestCase::class] as $testCase) {
        if (strcasecmp(ltrim($class, '\\'), $testCase) === 0 || is_subclass_of($class, $testCase)) {
            return true;
        }
    }

    return false;
}

/**
 * The classes a Pest file gives its tests with `uses()`, `pest()->extend()` or `pest()->use()`, resolved with its
 * imports and its namespace.
 *
 * @return array<int, string>
 */
function classesGivenToTheTests(string $code): array
{
    preg_match('/^namespace\s+([\w\\\\]+)\s*;/m', $code, $namespace);
    preg_match_all('/^use\s+([\w\\\\]+)(?:\s+as\s+(\w+))?\s*;/m', $code, $imports, PREG_SET_ORDER);

    $aliases = [];

    foreach ($imports as $import) {
        $aliases[strtolower(($import[2] ?? '') ?: substr(strrchr('\\'.$import[1], '\\'), 1))] = $import[1];
    }

    preg_match_all('/(?:\buses|->extends?|->use)\s*\(([^;]*)/', $code, $calls);
    preg_match_all('/(\\\\?[\w\\\\]+)::class/', implode(' ', $calls[1]), $names);

    return array_map(function (string $name) use ($aliases, $namespace): string {
        if (str_starts_with($name, '\\')) {
            return substr($name, 1);
        }

        [$first] = explode('\\', $name);

        if (isset($aliases[strtolower($first)])) {
            return $aliases[strtolower($first)].substr($name, strlen($first));
        }

        return isset($namespace[1]) ? $namespace[1].'\\'.$name : $name;
    }, $names[1]);
}

test('no unit test boots the application', function () {
    // tests/Pest.php gives this file its base class like any other of the folder.
    expect(bootsTheApplication(static::class))->toBeFalse('tests/Pest.php gives tests/Unit a test case that boots the application.');

    $offenders = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__)) as $file) {
        if (! str_ends_with($file->getFilename(), 'Test.php')) {
            continue;
        }

        $relative = str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen(__DIR__) + 1));
        // Without its heredocs and nowdocs: code a test reads as a string, like the one below, does not run.
        $code = preg_replace('/<<<\s*([\'"]?)(\w+)\1\R.*?\R\s*\2\b/s', "''", file_get_contents($file->getPathname()));

        if (preg_match('/^(?:(?:abstract|final|readonly)\s+)*class\s+\w+/m', $code)) {
            $class = 'Datalogix\\Guardian\\Tests\\Unit\\'.$relative;

            // A namespace that does not match the path would make the class below unknown, and the test pass.
            expect(class_exists($class))->toBeTrue("{$class} is not declared in {$file->getPathname()}.");

            if (bootsTheApplication($class)) {
                $offenders[] = $class;
            }

            continue;
        }

        // A Pest file: the class Pest makes of it extends what tests/Pest.php or the file gives it. It exists once Pest
        // has loaded the file, so not when this test runs alone: what the file gives is also read from its code.
        $generated = 'P\\Tests\\Unit\\'.$relative;

        foreach ([...(class_exists($generated, false) ? [$generated] : []), ...classesGivenToTheTests($code)] as $class) {
            if (bootsTheApplication($class)) {
                $offenders[] = $file->getPathname().' ('.$class.')';
            }
        }
    }

    expect($offenders)->toBe([], 'Move these tests to tests/Feature.');
});

test('the classes a pest file gives its tests are found', function () {
    $code = <<<'PHP'
        <?php

        namespace Datalogix\Guardian\Tests\Unit\Support;

        use Datalogix\Guardian\Testing\TestCase;
        use Orchestra\Testbench\TestCase as Testbench;

        pest()->extend(TestCase::class)->use(Concerns\Helpers::class);
        uses(Testbench::class, \Illuminate\Foundation\Testing\TestCase::class);
        PHP;

    expect(classesGivenToTheTests($code))->toBe([
        TestCase::class,
        'Datalogix\\Guardian\\Tests\\Unit\\Support\\Concerns\\Helpers',
        ApplicationTestCase::class,
        LaravelTestCase::class,
    ]);
});
