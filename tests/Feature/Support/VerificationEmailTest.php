<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\VerificationEmail;
use Datalogix\Guardian\Tests\Fixtures\ExtendedVerificationListener;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Support\Facades\Event;

it('recognizes the listener laravel registers', function (mixed $listener, bool $recognized) {
    Event::forget(Registered::class);
    Event::listen(Registered::class, $listener);

    expect(VerificationEmail::isSentByLaravel())->toBe($recognized);
})->with([
    'the class' => [SendEmailVerificationNotification::class, true],
    'the class and its method' => [SendEmailVerificationNotification::class.'@handle', true],
    'the class and its method as an array' => [[SendEmailVerificationNotification::class, 'handle'], true],
    'a class extending it' => [ExtendedVerificationListener::class, true],
    'a class extending it, as an array' => [[ExtendedVerificationListener::class, 'handle'], true],
    'an instance and its method' => [[new SendEmailVerificationNotification, 'handle'], true],
    'another class' => ['App\\Listeners\\WelcomeNewUser', false],
    // Passed as it is: Pest calls no closure given to a `mixed` parameter.
    'a closure' => [fn (Registered $event): null => null, false],
]);

test('nothing is recognized without listeners', function () {
    Event::forget(Registered::class);

    expect(VerificationEmail::isSentByLaravel())->toBeFalse();
});
