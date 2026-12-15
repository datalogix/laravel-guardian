<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Fixtures\Enums\RawEmailIdentifier;
use Datalogix\Guardian\Tests\Fixtures\Users\StringKeyUser;
use Datalogix\Guardian\Tests\Fixtures\Users\UlidKeyUser;
use Datalogix\Guardian\Tests\Fixtures\Users\UppercaseIdentifierUser;
use Datalogix\Guardian\Tests\Fixtures\Users\UuidKeyUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()]);
});

dataset('keyedUsers', [
    'uuid' => [UuidKeyUser::class, 'uuid'],
    'ulid' => [UlidKeyUser::class, 'ulid'],
]);

/**
 * A user of a model keyed by something other than an integer, in a table with that type of key.
 */
function createKeyedUser(string $model, string $keyColumn, array $attributes = []): User
{
    Schema::create('keyed_users', function (Blueprint $table) use ($keyColumn): void {
        $table->{$keyColumn}('id')->primary();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->boolean('can_access')->default(true);
        $table->rememberToken();
        $table->timestamps();
    });
    config(['auth.providers.users.model' => $model]);
    Auth::forgetGuards();

    return $model::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('password'), ...$attributes]);
}

test('a user whose identifier is read in another case is found', function (bool $keepsTheCase) {
    config(['auth.providers.users.model' => UppercaseIdentifierUser::class]);
    Auth::forgetGuards();

    if ($keepsTheCase) {
        Guardian::getDefaultFortress()->identifierType(RawEmailIdentifier::Email);
    }

    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutput('Logged out JANE@EXAMPLE.COM (0 session(s)).')
        ->doesntExpectOutputToContain('Users not found')
        ->assertSuccessful();
})->with([
    'normalized identifier' => [false],
    'identifier keeping the case' => [true],
]);

test('a value that cannot be a key is not looked for', function (string $model, string $keyColumn) {
    // A uuid column of PostgreSQL fails on a value that is no UUID instead of finding nothing.
    $user = createKeyedUser($model, $keyColumn);

    $this->artisan('guardian:logout', ['users' => [(string) $user->getKey(), 'not-a-key'], '--id' => true])
        ->expectsOutput('Logged out jane@example.com (0 session(s)).')
        ->expectsOutput('Users not found: not-a-key')
        ->assertFailed();
})->with('keyedUsers');

test('a value typed in both cases counts as found only in the case read', function () {
    config(['auth.providers.users.model' => UppercaseIdentifierUser::class]);
    Auth::forgetGuards();
    Guardian::getDefaultFortress()->identifierType(RawEmailIdentifier::Email);
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com', 'JANE@EXAMPLE.COM']])
        ->expectsOutput('Logged out JANE@EXAMPLE.COM (0 session(s)).')
        ->expectsOutput('Users not found: jane@example.com')
        ->assertFailed();
});

test('an identifier given with id is not found', function () {
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com'], '--id' => true])
        ->expectsOutput('Users not found: jane@example.com')
        ->assertFailed();
});

it('logs out the users of the fortress given', function () {
    $fortresses = [];
    Event::listen(RevokingAccess::class, function (RevokingAccess $event) use (&$fortresses): void {
        $fortresses[] = $event->fortress->getId();
    });
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com'], '--fortress' => 'admin'])->assertSuccessful();

    expect($fortresses)->toBe(['admin']);
});

it('logs out the users of the default fortress without one given', function () {
    $fortresses = [];
    Event::listen(RevokingAccess::class, function (RevokingAccess $event) use (&$fortresses): void {
        $fortresses[] = $event->fortress->getId();
    });
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])->assertSuccessful();

    expect($fortresses)->toBe(['default']);
});

test('the listeners of a logout see the fortress given as the current one', function () {
    $current = [];
    Event::listen(RevokingAccess::class, function () use (&$current): void {
        $current[] = Guardian::getCurrentOrDefaultFortress()->getId();
    });
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com'], '--fortress' => 'admin'])->assertSuccessful();

    expect($current)->toBe(['admin']);
});

test('an unknown fortress fails', function () {
    $this->artisan('guardian:logout', ['users' => ['jane@example.com'], '--fortress' => 'missing'])
        ->expectsOutput('There is no fortress [missing]: use one of default, admin.')
        ->assertFailed();
});

test('a user that fails does not keep the others logged in', function () {
    Exceptions::fake();
    Event::listen(RevokingAccess::class, function (RevokingAccess $event): void {
        if ($event->user->getAttribute('email') === 'jane@example.com') {
            throw new RuntimeException('The sessions table is gone.');
        }
    });
    $this->createUser(['email' => 'jane@example.com']);
    $this->createUser(['email' => 'john@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com', 'john@example.com']])
        ->expectsOutput('Could not log out jane@example.com: The sessions table is gone.')
        ->expectsOutput('Logged out john@example.com (0 session(s)).')
        ->assertFailed();

    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'The sessions table is gone.');
});

test('a key with spaces is found', function () {
    $user = $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => [' '.$user->getKey()], '--id' => true])
        ->expectsOutput('Logged out jane@example.com (0 session(s)).')
        ->assertSuccessful();
});

test('a user the fortress keeps out is logged out too', function () {
    $this->createUser(['email' => 'jane@example.com', 'can_access' => false]);

    // Blocked once taken over: what keeps it logged in must still end.
    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutput('Logged out jane@example.com (0 session(s)).')
        ->assertSuccessful();
});

test('the command logs users out whatever the case typed', function () {
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['Jane@example.com']])
        ->expectsOutput('Logged out jane@example.com (0 session(s)).')
        ->assertSuccessful();
});

test('a key typed with leading zeros finds the user', function () {
    $user = $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['0'.$user->getKey()], '--id' => true])
        ->expectsOutput('Logged out jane@example.com (0 session(s)).')
        ->doesntExpectOutputToContain('Users not found')
        ->assertSuccessful();
});

test('a key past the largest integer is not taken for the largest one', function () {
    $this->createUser(['id' => PHP_INT_MAX, 'email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['99999999999999999999'], '--id' => true])
        ->expectsOutput('Users not found: 99999999999999999999')
        ->doesntExpectOutputToContain('Logged out')
        ->assertFailed();

    $this->artisan('guardian:logout', ['users' => ['0'.PHP_INT_MAX], '--id' => true])
        ->expectsOutput('Logged out jane@example.com (0 session(s)).')
        ->assertSuccessful();
});

test('the users not found are told as typed', function () {
    $this->artisan('guardian:logout', ['users' => ['Nobody@Example.com']])
        ->expectsOutput('Users not found: Nobody@Example.com')
        ->assertFailed();
});

test('a unique id typed with spaces finds the user', function (string $model, string $keyColumn) {
    $user = createKeyedUser($model, $keyColumn);

    $this->artisan('guardian:logout', ['users' => [' '.$user->getKey().' '], '--id' => true])
        ->expectsOutput('Logged out jane@example.com (0 session(s)).')
        ->assertSuccessful();
})->with('keyedUsers');

test('the sessions the listeners log out are counted', function () {
    Event::listen(RevokingAccess::class, fn (RevokingAccess $event) => $event->addLoggedOutSessions(2));
    $this->createUser(['email' => 'jane@example.com']);

    $this->artisan('guardian:logout', ['users' => ['jane@example.com']])
        ->expectsOutput('Logged out jane@example.com (2 session(s)).')
        ->assertSuccessful();
});

test('a string key with leading zeros keeps them', function () {
    createKeyedUser(StringKeyUser::class, 'string', ['id' => '007']);

    $this->artisan('guardian:logout', ['users' => ['007'], '--id' => true])
        ->expectsOutput('Logged out jane@example.com (0 session(s)).')
        ->doesntExpectOutputToContain('Users not found')
        ->assertSuccessful();
});
