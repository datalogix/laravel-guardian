<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Users\UppercaseIdentifierUser;
use Illuminate\Support\Facades\Auth;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->identifierType(Identifier::LoginName)]);
});

test('a login read in another case is found though its case is kept', function () {
    config(['auth.providers.users.model' => UppercaseIdentifierUser::class]);
    Auth::forgetGuards();
    $this->createUser(['login' => 'jane.doe']);

    $this->artisan('guardian:logout', ['users' => ['jane.doe', 'john.doe']])
        ->expectsOutput('Logged out JANE.DOE (0 session(s)).')
        ->expectsOutput('Users not found: john.doe')
        ->assertFailed();
});

test('a user without an identifier is told by its key', function () {
    $user = $this->createUser(['login' => null]);

    $this->artisan('guardian:logout', ['users' => [(string) $user->getKey()], '--id' => true])
        ->expectsOutput("Logged out {$user->getKey()} (0 session(s)).")
        ->assertSuccessful();
});
