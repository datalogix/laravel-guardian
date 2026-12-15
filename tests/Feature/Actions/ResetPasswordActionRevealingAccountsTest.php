<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Exceptions\PasswordResetException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\RecordingTimebox;
use Datalogix\Guardian\Tests\Concerns\ResetsPasswordThroughTheAction;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(ResetsPasswordThroughTheAction::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->passwordReset(revealsAccounts: true)]);
});

test('a user kept out is answered like an unknown one without the timebox when the fortress reveals accounts', function () {
    $user = $this->createUser(['can_access' => false]);
    $this->app->instance(Timebox::class, $timebox = new RecordingTimebox);

    try {
        $this->resetTo($user->email, Password::broker()->createToken($user), 'NewPassword123!');
        $this->fail('A user kept out of the fortress reset the password.');
    } catch (PasswordResetException $exception) {
        expect($exception->getMessage())->toBe(PasswordResetException::forStatus(Password::INVALID_USER)->getMessage());
    }

    expect($timebox->microseconds)->toBe([]);
});

test('an unknown identifier is told when the fortress reveals accounts', function () {
    expect(fn () => $this->resetTo('nobody@example.com', 'invalid-token', 'NewPassword123!'))
        ->toThrow(PasswordResetException::class, PasswordResetException::forStatus(Password::INVALID_USER)->getMessage());
});
