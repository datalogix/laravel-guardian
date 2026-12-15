<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\SoftDeletingUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.users.model', SoftDeletingUser::class);

    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

beforeEach(function () {
    // The `secretsOnly` of each forgetting the plugins were told of.
    $this->forgotten = [];

    Schema::table('users', fn (Blueprint $table) => $table->softDeletes());
    Event::listen(ForgettingUserData::class, fn (ForgettingUserData $event): bool => $this->forgotten[] = $event->secretsOnly);
});

function softDeletingUser(): SoftDeletingUser
{
    return SoftDeletingUser::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret')]);
}

test('a soft deleted user loses its secrets only', function () {
    $user = softDeletingUser();

    $user->delete();

    expect($this->forgotten)->toBe([true]);
});

test('a force deleted user is forgotten', function () {
    $user = softDeletingUser();

    $user->forceDelete();

    expect($this->forgotten)->toBe([false]);
});
