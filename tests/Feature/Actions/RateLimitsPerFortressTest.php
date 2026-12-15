<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ConfirmPassword;
use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()]);
});

function inFortress(string $id): void
{
    Guardian::setCurrentFortress(Guardian::getFortress($id));
}

function errorOfAttempt(callable $attempt): ValidationException
{
    try {
        $attempt();
    } catch (ValidationException $exception) {
        return $exception;
    }

    test()->fail('The attempt passed.');
}

test('password confirmations are limited per fortress', function () {
    $this->freezeTime();
    $this->actingAs($this->createUser(['password' => Hash::make('secret')]));
    $wrong = fn () => app(ConfirmPassword::class)(['password' => 'wrong']);

    inFortress('default');
    for ($i = 0; $i < Guardian::getConfirmPasswordFeature()->getMaxAttempts(); $i++) {
        errorOfAttempt($wrong);
    }
    expect(errorOfAttempt($wrong)->getMessage())->toBe(PasswordConfirmationException::rateLimited(60)->getMessage());

    // User 1 of the admin fortress has attempts of their own.
    inFortress('admin');
    expect(errorOfAttempt($wrong)->getMessage())->toBe(PasswordConfirmationException::invalid()->getMessage());
});

test('login attempts are limited per fortress', function () {
    $this->freezeTime();
    $wrong = fn () => app(Login::class)(['identifier' => 'someone@example.com', 'password' => 'wrong']);

    inFortress('default');
    for ($i = 0; $i < Guardian::getLoginFeature()->getMaxAttempts(); $i++) {
        errorOfAttempt($wrong);
    }
    expect(errorOfAttempt($wrong)->getMessage())->toBe(LoginException::rateLimited(60)->getMessage());

    // The same login at the admin fortress is another account.
    inFortress('admin');
    expect(errorOfAttempt($wrong)->getMessage())->toBe(LoginException::invalid()->getMessage());
});
