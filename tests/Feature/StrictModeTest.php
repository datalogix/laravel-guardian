<?php

/**
 * Applications often run with `Model::shouldBeStrict()`: Guardian must not read the columns a table may lack,
 * like those of a feature another fortress has, or a name when users log in with a CPF.
 */

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Events\CollectingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->default()]);
});

beforeEach(function () {
    Notification::fake();
    User::query()->insert(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret123'), 'can_access' => true]);

    Schema::table('users', fn (Blueprint $table) => $table->dropColumn('name'));

    Model::shouldBeStrict();
});

afterEach(function () {
    Model::shouldBeStrict(false);
});

test('a user logs in without a name column', function () {
    app(Login::class)(['identifier' => 'jane@example.com', 'password' => 'secret123']);

    $this->assertAuthenticated();
});

test('a user resets the password without a name column', function () {
    app(ResetPassword::class)([
        'token' => Password::broker()->createToken(User::firstWhere('email', 'jane@example.com')),
        'email' => 'jane@example.com',
        'password' => 'Chosen-password-1',
        'password_confirmation' => 'Chosen-password-1',
    ]);

    expect(Hash::check('Chosen-password-1', User::firstWhere('email', 'jane@example.com')->password))->toBeTrue();
});

test('the data of a user without a name column is collected', function () {
    $user = User::firstWhere('email', 'jane@example.com');

    event($collecting = new CollectingUserData(Guardian::getCurrentOrDefaultFortress(), $user));

    expect($collecting->sections())->toBe([]);
    expect(UserAttributes::get($user, 'email'))->toBe('jane@example.com');
    expect(UserAttributes::get($user, 'name'))->toBeNull();
});
