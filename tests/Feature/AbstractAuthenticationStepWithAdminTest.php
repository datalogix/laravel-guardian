<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Concerns\BuildsAbstractAuthenticationSteps;
use Symfony\Component\HttpKernel\Exception\HttpException;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsAbstractAuthenticationSteps::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()]);
});

test('its state is kept under its own fortress whatever the current one', function () {
    $admin = Guardian::getFortress('admin');

    expect($this->step(fortress: $admin)->key('terms.user'))->toBe('guardian.admin.terms.user');
});

test('access is checked by its own fortress', function () {
    $admin = Guardian::getFortress('admin');
    $user = new class extends User
    {
        public function canAccessFortress(Fortress $fortress): bool
        {
            return $fortress->getId() !== 'admin';
        }
    };

    $this->step($user)->authorize($user);

    expect(fn () => $this->step($user, $admin)->authorize($user))->toThrow(HttpException::class);
});
