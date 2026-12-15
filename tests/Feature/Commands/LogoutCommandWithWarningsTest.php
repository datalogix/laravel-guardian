<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Fortress;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->logoutWarning('cache', fn (): string => 'The cache keeps them for a minute.')]);
});

it('tells what keeps the sessions open for the users logged out', function () {
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutput('[default] Nothing logs the open sessions out on their next request: they last until they expire.')
        // The warning of a plugin is told too, though nothing checks the sessions.
        ->expectsOutput('[default] The cache keeps them for a minute.')
        ->assertSuccessful();
});

test('nothing is told when no user was found', function () {
    $this->artisan('guardian:logout', ['users' => ['nobody@example.com']])
        ->doesntExpectOutputToContain('[default]')
        ->assertFailed();
});

test('the warnings are not told when the only user fails', function () {
    Exceptions::fake();
    Event::listen(RevokingAccess::class, fn () => throw new RuntimeException('The sessions table is gone.'));
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutput('Could not log out jane@example.com: The sessions table is gone.')
        ->doesntExpectOutputToContain('[default]')
        ->assertFailed();
});

test('the warnings of the fortress given are told for a user it keeps out', function () {
    $this->createUser(['email' => 'jane@example.com', 'can_access' => false]);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutput('[default] The cache keeps them for a minute.')
        ->assertSuccessful();
});
