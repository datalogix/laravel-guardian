<?php

namespace Datalogix\Guardian\Tests\Feature;

use Illuminate\Support\Arr;

/**
 * @return array<string, mixed>
 */
function configWithEnv(string $name, ?string $value): array
{
    $previous = getenv($name);
    putenv($value === null ? $name : "{$name}={$value}");
    unset($_ENV[$name], $_SERVER[$name]);

    try {
        return require dirname(__DIR__, 2).'/config/guardian.php';
    } finally {
        // The environment outlives the application of the test.
        putenv($previous === false ? $name : "{$name}={$previous}");
    }
}

test('the framework defaults to livewire', function () {
    expect(configWithEnv('GUARDIAN_FRAMEWORK', null)['framework'])->toBe('livewire');
});

test('the framework comes from the environment', function () {
    expect(configWithEnv('GUARDIAN_FRAMEWORK', 'vue')['framework'])->toBe('vue');
});

test('a switch is on unless the environment turns it off', function (string $key, string $name) {
    expect(Arr::get(configWithEnv($name, null), $key))->toBeTrue();
    expect(Arr::get(configWithEnv($name, '0'), $key))->toBeFalse();
})->with([
    'migrations' => ['migrations', 'GUARDIAN_MIGRATIONS'],
    'pruning' => ['prune.schedule', 'GUARDIAN_PRUNE_SCHEDULE'],
    'forgetting deleted users' => ['forget_deleted_users', 'GUARDIAN_FORGET_DELETED_USERS'],
]);
