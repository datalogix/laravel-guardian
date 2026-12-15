<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('an instance listening is left to send the verification email once', function () {
    Event::forget(Registered::class);
    Event::listen(Registered::class, [new SendEmailVerificationNotification, 'handle']);
    Notification::fake();

    app(Register::class)([
        'name' => 'New User',
        'identifier' => 'new@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    Notification::assertSentToTimes(User::whereEmail('new@example.com')->firstOrFail(), VerifyEmail::class, 1);
});
