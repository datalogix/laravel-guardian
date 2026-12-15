<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Illuminate\Database\Eloquent\Model;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->passwordReset(false)]);
});

test('without a password reset only the user who just confirmed it logs in with the password', function () {
    $user = $this->createUser();

    expect(Guardian::loginMethodsFor($user))->toBe([]);

    $this->actingAs($user);
    Guardian::markPasswordConfirmed(method: 'passkey');

    expect(Guardian::loginMethodsFor($user))->toBe([]);

    Guardian::markPasswordConfirmed();

    expect(Guardian::loginMethodsFor($user))->toBe(['password']);
    expect(Guardian::loginMethodsFor($this->createUser(['email' => 'other@example.com'])))->toBe([]);
});

test('a user of another class with the same id does not get the password of the one who confirmed it', function () {
    $user = $this->createUser();
    $this->actingAs($user);
    Guardian::markPasswordConfirmed();

    expect(Guardian::loginMethodsFor((new Admin)->forceFill(['id' => $user->getKey()])))->toBe([]);
});

test('a plugin adds a way to login for the users it tells', function () {
    $fortress = Guardian::getDefaultFortress()->loginMethod('passkey', fn (Model $user, Fortress $fortress): bool => $user->email === 'ana@example.com');

    expect($fortress->loginMethodsFor($this->createUser(['email' => 'ana@example.com'])))->toBe(['passkey']);
    expect($fortress->loginMethodsFor($this->createUser(['email' => 'bia@example.com'])))->toBe([]);
});
