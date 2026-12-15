<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

test('with a password reset anyone can login with the password', function () {
    expect(Guardian::loginMethodsFor($this->createUser()))->toBe(['password']);
});

test('a user can do without a login method while another is left', function () {
    $user = $this->createUser();
    $fortress = Guardian::getDefaultFortress()->loginMethod('oauth', fn (): bool => true);

    expect($fortress->canLoginWithout($user, 'oauth'))->toBeTrue();
    expect($fortress->canLoginWithout($user, 'oauth', 'password'))->toBeFalse();
});

test('a login method is removed', function () {
    $fortress = Guardian::getDefaultFortress()->withoutLoginMethod('password');

    expect($fortress->loginMethodsFor($this->createUser()))->toBe([]);
});
