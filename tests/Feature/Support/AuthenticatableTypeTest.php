<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\Database\AuthenticatableType;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use stdClass;

// An application that adds a morph map after the plugins kept rows under the class name.

afterEach(function () {
    Relation::morphMap([], merge: false);
});

function aliasTheUser(): void
{
    Relation::morphMap(['user' => User::class]);
}

test('new rows keep the morph alias', function () {
    aliasTheUser();

    expect(AuthenticatableType::of($this->createUser()))->toBe('user')
        ->and(AuthenticatableType::of(User::class))->toBe('user')
        ->and(AuthenticatableType::modelClass('user'))->toBe(User::class);
});

test('rows kept under the class name still count', function () {
    $user = $this->createUser();

    expect(AuthenticatableType::candidates($user))->toBe([User::class]);

    aliasTheUser();

    expect(AuthenticatableType::candidates($user))->toBe(['user', User::class]);
});

test('a morph alias also finds the rows kept under the class name', function () {
    aliasTheUser();

    expect(AuthenticatableType::candidates('user'))->toBe(['user', User::class]);
});

test('what is not a model keeps its name', function () {
    expect(AuthenticatableType::of('App\\Models\\Gone'))->toBe('App\\Models\\Gone')
        ->and(AuthenticatableType::of(new stdClass))->toBe(stdClass::class)
        ->and(AuthenticatableType::of(stdClass::class))->toBe(stdClass::class)
        ->and(AuthenticatableType::modelClass('App\\Models\\Gone'))->toBe('App\\Models\\Gone');
});
