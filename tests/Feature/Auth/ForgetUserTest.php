<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Exceptions\UnsavedUserException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    // The key of each user the plugins were told to forget, and its `secretsOnly`.
    $this->forgotten = [];
    Event::listen(ForgettingUserData::class, fn (ForgettingUserData $event): array => $this->forgotten[] = [$event->user->getKey(), $event->secretsOnly]);
});

it('tells the plugins to forget the user only', function () {
    $user = $this->createUser();
    $this->createUser();

    Guardian::forgetUser($user);

    expect($this->forgotten)->toBe([[$user->getKey(), false]]);
});

it('cannot forget an unsaved user', function () {
    expect(fn () => Guardian::forgetUser(new User))
        ->toThrow(UnsavedUserException::class, UnsavedUserException::cannotBeForgotten(User::class)->getMessage());

    expect($this->forgotten)->toBe([]);
});

it('may forget only the secrets of a soft deleted user', function () {
    $user = $this->createUser();

    Guardian::forgetUser($user, secretsOnly: true);

    expect($this->forgotten)->toBe([[$user->getKey(), true]]);
});

it('forgets a deleted user', function () {
    $user = $this->createUser();

    $user->delete();

    expect($this->forgotten)->toBe([[$user->getKey(), false]]);
});

it('tells the plugins the key and the type of the user', function () {
    Event::fake([ForgettingUserData::class]);
    $user = $this->createUser();

    $user->delete();

    Event::assertDispatched(ForgettingUserData::class, fn (ForgettingUserData $event): bool => $event->user->is($user)
        && $event->authenticatableId === $user->getKey()
        && $event->authenticatableType === $user->getMorphClass());
});

it('forgets nothing in a transaction rolled back', function () {
    $user = $this->createUser();

    DB::beginTransaction();
    Guardian::forgetUser($user);
    DB::rollBack();

    expect($this->forgotten)->toBe([]);
});

it('waits for the commit to forget the user', function () {
    $user = $this->createUser();

    DB::beginTransaction();
    Guardian::forgetUser($user);
    $beforeCommit = $this->forgotten;
    DB::commit();

    expect($beforeCommit)->toBe([])
        ->and($this->forgotten)->toBe([[$user->getKey(), false]]);
});
