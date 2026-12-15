<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\BareGuard;
use Datalogix\Guardian\Tests\Concerns\ResetsPasswordThroughTheAction;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(ResetsPasswordThroughTheAction::class);

defineEnvironment(function ($app) {
    $app['auth']->extend('bare', fn (): BareGuard => new BareGuard);
    $app['config']->set('auth.guards.bare', ['driver' => 'bare']);

    // The fortresses whose hook ran.
    $this->ran = [];

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->id('bare')->guard('bare')->savingPassword('ran', function (): void {
            $this->ran[] = 'bare';
        }),
    ]);
});

test('a fortress whose guard has no model is left out', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);

    $this->resetTo($user->email, Password::broker()->createToken($user), 'NewPassword123!');

    expect($this->ran)->toBe([]);
    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue();
});
