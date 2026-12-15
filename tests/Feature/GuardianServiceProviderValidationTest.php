<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\GuardianServiceProvider;
use Datalogix\Guardian\Tests\Concerns\FakesRunningInConsole;

uses(FakesRunningInConsole::class);

beforeEach(function () {
    $this->argv = $_SERVER['argv'];
});

afterEach(function () {
    $_SERVER['argv'] = $this->argv;
});

function callGuardianProvider(string $method, mixed ...$arguments): mixed
{
    return (fn () => $this->{$method}(...$arguments))->call(app()->getProvider(GuardianServiceProvider::class));
}

test('only the maintenance commands skip the validation', function (string $command, bool $validates) {
    $_SERVER['argv'] = ['artisan', $command];

    expect(callGuardianProvider('validatesFortresses'))->toBe($validates);
})->with([
    'config:clear' => ['config:clear', false],
    'config:cache' => ['config:cache', false],
    'cache:clear' => ['cache:clear', false],
    'optimize:clear' => ['optimize:clear', false],
    'package:discover' => ['package:discover', false],
    'vendor:publish' => ['vendor:publish', false],
    'route:cache' => ['route:cache', true],
    'migrate' => ['migrate', true],
    'about' => ['about', true],
]);

test('the commands making the tables are told apart', function (string $command, bool $makesTables) {
    $_SERVER['argv'] = ['artisan', $command];

    expect(callGuardianProvider('runningCommand', GuardianServiceProvider::SCHEMA_COMMANDS))->toBe($makesTables);
})->with([
    'migrate' => ['migrate', true],
    'migrate:fresh' => ['migrate:fresh', true],
    'db:seed' => ['db:seed', true],
    'route:cache' => ['route:cache', false],
    'optimize' => ['optimize', false],
]);

test('the command is found after the options given before it', function (array $words) {
    $_SERVER['argv'] = ['artisan', ...$words];

    expect(callGuardianProvider('runningCommand', GuardianServiceProvider::SCHEMA_COMMANDS))->toBeTrue();
})->with([
    'an option with its value' => [['--env=staging', 'migrate']],
    'an option and its value' => [['--env', 'staging', 'migrate']],
    'a flag' => [['-q', 'migrate']],
    'a flag and an option' => [['--no-interaction', '--env=staging', 'migrate', '--force']],
]);

test('only options name no command', function (array $words) {
    expect(callGuardianProvider('commandName', $words))->toBeNull();
})->with([
    'nothing' => [[]],
    'an option and its value' => [['--env', 'testing']],
    'flags' => [['-q', '--no-interaction']],
]);

test('words that are not strings name no command', function () {
    expect(callGuardianProvider('commandName', [null, 5, 'migrate']))->toBe('migrate');
});

test('the web validates only while developing', function (string $environment, bool $debug, bool $validates) {
    $this->runningInConsole(false);
    [$this->app['env'], $this->app['config']['app.debug']] = [$environment, $debug];

    expect(callGuardianProvider('validatesFortresses'))->toBe($validates);
})->with([
    'production with debug' => ['production', true, true],
    'local' => ['local', false, true],
    'production' => ['production', false, false],
]);
