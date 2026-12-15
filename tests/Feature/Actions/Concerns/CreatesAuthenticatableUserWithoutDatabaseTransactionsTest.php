<?php

namespace Datalogix\Guardian\Tests\Feature\Actions\Concerns;

use Datalogix\Guardian\Exceptions\EmailVerificationConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\CreatesAuthenticatableUserHarness;
use Datalogix\Guardian\Tests\Fixtures\Users\DenyingUser;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Foundation\Auth\User as AuthUser;
use RuntimeException;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(CreatesAuthenticatableUserHarness::class);

// Without a transaction to roll back, only checking before saving keeps the user out of the table.
defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->databaseTransactions(false)]);
});

test('a user who cannot access the fortress is not saved', function () {
    try {
        $this->harness()->create(DenyingUser::class, ['name' => 'Someone', 'email' => 'denied@example.com', 'password' => 'x']);
        $this->fail('The user was created.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('cannot access');
    }

    $this->assertDatabaseMissing('users', ['email' => 'denied@example.com']);
});

test('a user the verification email cannot be sent to is not saved', function () {
    $modelClass = (new class extends AuthUser implements MustVerifyEmailContract
    {
        protected $table = 'users';

        protected $guarded = [];
    })::class;

    try {
        $this->harness()->create($modelClass, ['name' => 'Someone', 'email' => 'unnotifiable@example.com', 'password' => 'x']);
        $this->fail('The user was created.');
    } catch (EmailVerificationConfigurationException $exception) {
        expect($exception->getMessage())->toBe(EmailVerificationConfigurationException::notNotifiable($modelClass)->getMessage());
    }

    $this->assertDatabaseMissing('users', ['email' => 'unnotifiable@example.com']);
});
