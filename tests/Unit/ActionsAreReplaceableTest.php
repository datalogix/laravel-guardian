<?php

namespace Datalogix\Guardian\Tests\Unit;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

// An application, or a plugin, replaces an action by binding a subclass in the container:
// Guardian must never make one itself, nor keep anything of it out of reach of a subclass.

/**
 * @return array<string, class-string>
 */
function actions(): array
{
    $actions = [];

    foreach (glob(__DIR__.'/../../src/Actions/*.php') as $file) {
        $name = basename($file, '.php');
        $actions[$name] = 'Datalogix\\Guardian\\Actions\\'.$name;
    }

    return $actions;
}

/**
 * @return array<int, string>
 */
function offendersIn(string $code, string $directory): array
{
    $offenders = [];
    $names = [];

    foreach (array_keys(actions()) as $name) {
        // Another class of the same name, such as Laravel's ResetPassword notification.
        if (preg_match('/^use (?!Datalogix\\\\Guardian\\\\Actions\\\\)[\\w\\\\]+\\\\'.$name.';/m', $code)) {
            continue;
        }

        // A class of the same name in the namespace of the file, such as `Framework\Livewire\Pages\Login`.
        if (is_file($directory.'/'.$name.'.php') && realpath($directory) !== realpath(__DIR__.'/../../src/Actions')) {
            continue;
        }

        $names[] = $name;
    }

    // An action imported under another name, such as `Login as LoginAction` next to the Login page.
    preg_match_all('/^use Datalogix\\\\Guardian\\\\Actions\\\\\w+ as (\w+);/m', $code, $aliases);

    foreach ([...$names, ...$aliases[1]] as $name) {
        // `Login::rules()` would skip a subclass bound in its place: `$action::rules()` does not.
        if (preg_match('/(new\s+(\\\\?[\w\\\\]*\\\\)?'.$name.'\b|[^\w\\\\$>]'.$name.'::(?!class\b)\w+)/', $code, $match)) {
            $offenders[] = trim($match[0]);
        }
    }

    return $offenders;
}

test('no action is made or called without the container', function () {
    $offenders = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src')) as $file) {
        if (str_ends_with($file->getFilename(), '.php')) {
            foreach (offendersIn(file_get_contents($file->getPathname()), $file->getPath()) as $offender) {
                $offenders[] = $file->getFilename().': '.$offender;
            }
        }
    }

    expect($offenders)->toBe([]);
});

test('an action imported under another name is found', function () {
    $code = <<<'PHP'
        <?php

        namespace Datalogix\Guardian\Framework\Livewire\Pages;

        use Datalogix\Guardian\Actions\Login as LoginAction;

        $rules = LoginAction::rules();
        PHP;

    expect(offendersIn($code, __DIR__.'/../../src/Framework/Livewire/Pages'))->toBe(['LoginAction::rules']);
});

test('an action made without the container is found', function () {
    $code = <<<'PHP'
        <?php

        namespace Datalogix\Guardian\Http\Controllers;

        use Datalogix\Guardian\Actions\Logout;

        (new Logout)->handle();
        PHP;

    expect(offendersIn($code, __DIR__.'/../../src/Http/Controllers'))->toBe(['new Logout']);
});

test('every action can be extended', function () {
    $offenders = [];

    foreach (actions() as $class) {
        $reflection = new ReflectionClass($class);

        if ($reflection->isFinal()) {
            $offenders[] = "{$class} is final";
        }

        foreach ($reflection->getMethods() as $method) {
            if ($method->getDeclaringClass()->getName() !== $class) {
                continue;
            }

            if ($method->isPrivate()) {
                $offenders[] = "{$class}::{$method->getName()}() is private";
            } elseif ($method->isFinal()) {
                $offenders[] = "{$class}::{$method->getName()}() is final";
            }
        }

        foreach ($reflection->getReflectionConstants() as $constant) {
            if ($constant->getDeclaringClass()->getName() !== $class) {
                continue;
            }

            if ($constant->isPrivate()) {
                $offenders[] = "{$class}::{$constant->getName()} is private";
            } elseif ($constant->isFinal()) {
                $offenders[] = "{$class}::{$constant->getName()} is final";
            }
        }

        foreach ($reflection->getProperties() as $property) {
            if ($property->isPrivate() && $property->getDeclaringClass()->getName() === $class) {
                $offenders[] = "{$class}::\${$property->getName()} is private";
            }
        }
    }

    expect($offenders)->toBe([]);
});
