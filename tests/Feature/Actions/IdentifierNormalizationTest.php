<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Concerns\RegistersThroughTheAction;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(RegistersThroughTheAction::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->registration()->emailVerification(isRequired: false)]);
});

test('an e-mail is stored in lower case and unique whatever its case', function () {
    $this->register(['identifier' => 'Foo@Example.com']);

    $this->assertDatabaseHas('users', ['email' => 'foo@example.com']);

    expect(fn () => $this->register(['identifier' => 'FOO@example.COM']))
        ->toThrow(RegistrationException::class, RegistrationException::alreadyTaken('identifier', __('Email'))->getMessage());
});

test('an e-mail logs in whatever its case', function () {
    $this->register(['identifier' => 'foo@example.com']);

    app(Login::class)(['identifier' => 'FOO@Example.com', 'password' => 'Secret-Pass-123!']);

    expect(Guardian::isAuthenticated())->toBeTrue();
});

test('a reset link is sent whatever the case of the e-mail', function () {
    Notification::fake();
    $this->register(['identifier' => 'foo@example.com']);

    app(ForgotPassword::class)(['identifier' => 'FOO@Example.com']);

    Notification::assertSentTo(User::whereEmail('foo@example.com')->firstOrFail(), ResetPassword::class);
});
