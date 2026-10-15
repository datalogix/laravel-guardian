<?php

namespace Datalogix\Guardian\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/**
 * An application, or a plugin, replaces an action by binding a subclass in the container:
 * Guardian must never make one itself, nor keep anything of it out of reach of a subclass.
 */
class ActionsAreReplaceableTest extends TestCase
{
    /**
     * @return array<string, class-string>
     */
    protected function actions(): array
    {
        $actions = [];

        foreach (glob(__DIR__.'/../../src/Actions/*.php') as $file) {
            $name = basename($file, '.php');
            $actions[$name] = 'Datalogix\\Guardian\\Actions\\'.$name;
        }

        return $actions;
    }

    public function test_no_action_is_made_or_called_without_the_container(): void
    {
        $actions = $this->actions();
        $offenders = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src')) as $file) {
            if (! str_ends_with($file->getFilename(), '.php')) {
                continue;
            }

            $code = file_get_contents($file->getPathname());

            foreach (array_keys($actions) as $name) {
                // Another class of the same name, such as Laravel's ResetPassword notification.
                if (preg_match('/^use (?!Datalogix\\\\Guardian\\\\Actions\\\\)[\\w\\\\]+\\\\'.$name.';/m', $code)) {
                    continue;
                }

                // `Login::rules()` would skip a subclass bound in its place: `$action::rules()` does not.
                if (preg_match('/(new\s+(\\\\?[\w\\\\]*\\\\)?'.$name.'\s*\(|[^\w\\\\$>]'.$name.'::(?!class\b)\w+)/', $code, $match)) {
                    $offenders[] = $file->getFilename().': '.trim($match[0]);
                }
            }
        }

        $this->assertSame([], $offenders);
    }

    public function test_every_action_can_be_extended(): void
    {
        $offenders = [];

        foreach ($this->actions() as $class) {
            $reflection = new ReflectionClass($class);

            if ($reflection->isFinal()) {
                $offenders[] = "{$class} is final";
            }

            foreach ($reflection->getMethods() as $method) {
                if ($method->isPrivate() && $method->getDeclaringClass()->getName() === $class) {
                    $offenders[] = "{$class}::{$method->getName()}() is private";
                }
            }

            foreach ($reflection->getProperties() as $property) {
                if ($property->isPrivate() && $property->getDeclaringClass()->getName() === $class) {
                    $offenders[] = "{$class}::\${$property->getName()} is private";
                }
            }
        }

        $this->assertSame([], $offenders);
    }
}
