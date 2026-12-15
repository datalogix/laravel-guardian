<?php

namespace Datalogix\Guardian\Tests\Feature\Actions\Concerns;

use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Concerns\CreatesAuthenticatableUserHarness;
use Datalogix\Guardian\Tests\Fixtures\Users\DefaultFillableUser;
use Datalogix\Guardian\Tests\Fixtures\Users\GuardedUser;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;

uses(CreatesAuthenticatableUserHarness::class);

test('a unique constraint violation is translated through its handler without being reported', function () {
    // Its SQL holds what the user typed: it stays out of the logs.
    Exceptions::fake();
    $this->createUser(['email' => 'taken@example.com']);

    try {
        $this->harness()->create(User::class, ['name' => 'Someone', 'email' => 'taken@example.com', 'password' => 'x']);
        $this->fail('The duplicate was created.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('duplicate');
    }

    Exceptions::assertNothingReported();
});

test('another query exception is rethrown as is', function () {
    // Each database words this error differently: only the type is checked.
    try {
        $this->harness()->create(User::class, ['email' => 'noname@example.com', 'password' => 'x']);
        $this->fail('The missing column was not reported.');
    } catch (QueryException $exception) {
        expect($exception)->not->toBeInstanceOf(UniqueConstraintViolationException::class);
    }
});

test('mass assignment protection is reported and translated through its handler', function () {
    Exceptions::fake();

    try {
        $this->harness()->create(GuardedUser::class, ['name' => 'Someone']);
        $this->fail('The guarded user was created.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('mass assignment');
    }

    Exceptions::assertReported(MassAssignmentException::class);
});

test('what guardian decides is kept whatever the fillable attributes of the model', function () {
    $user = $this->harness()->create(
        DefaultFillableUser::class,
        ['name' => 'Someone', 'email' => 'fillable@example.com', 'password' => 'x'],
        ['email_verified_at' => now()],
    );

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('what the user typed still follows the fillable attributes of the model', function () {
    $user = $this->harness()->create(
        DefaultFillableUser::class,
        ['name' => 'Someone', 'email' => 'typed@example.com', 'password' => 'x', 'can_access' => false],
    );

    expect((bool) $user->fresh()->can_access)->toBeTrue();
});
