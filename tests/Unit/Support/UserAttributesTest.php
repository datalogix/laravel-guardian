<?php

namespace Datalogix\Guardian\Tests\Unit\Support;

use Datalogix\Guardian\Support\Database\UserAttributes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User;
use Illuminate\Notifications\Notifiable;

test('columns and accessors are read but not missing columns', function () {
    $user = new class extends Model
    {
        protected function displayName(): Attribute
        {
            return Attribute::get(fn (): string => 'Jane Doe');
        }

        public function getNicknameAttribute(): string
        {
            return 'Jay';
        }
    };
    $user->setRawAttributes(['email' => 'jane@example.com']);
    $user->exists = true;

    Model::preventAccessingMissingAttributes();

    try {
        expect(UserAttributes::get($user, 'email'))->toBe('jane@example.com')
            ->and(UserAttributes::get($user, 'display_name'))->toBe('Jane Doe')
            ->and(UserAttributes::get($user, 'nickname'))->toBe('Jay')
            ->and(UserAttributes::get($user, 'phone_verified_at'))->toBeNull()
            ->and(UserAttributes::has($user, 'phone_verified_at'))->toBeFalse();
    } finally {
        Model::preventAccessingMissingAttributes(false);
    }
});

test('the password column is the one the model names', function () {
    $user = new class extends User
    {
        protected $authPasswordName = 'secret_hash';
    };

    expect(UserAttributes::passwordColumn($user))->toBe('secret_hash')
        ->and(UserAttributes::passwordColumn(User::class))->toBe('password');
});

test('the password column of a model that names none is password', function () {
    expect(UserAttributes::passwordColumn(new class extends Model {}))->toBe('password');
});

test('a user can receive mail only when it is notifiable and has an address', function () {
    $plain = new class extends Model {};
    $plain->setRawAttributes(['email' => 'jane@example.com']);

    $withoutEmail = new class extends Model
    {
        use Notifiable;
    };

    $emptyEmail = new class extends Model
    {
        use Notifiable;
    };
    $emptyEmail->setRawAttributes(['email' => null]);

    $withEmail = new class extends Model
    {
        use Notifiable;
    };
    $withEmail->setRawAttributes(['email' => 'jane@example.com']);

    $routed = new class extends Model
    {
        use Notifiable;

        public function routeNotificationForMail(): string
        {
            return 'jane@example.com';
        }
    };

    $routedNowhere = new class extends Model
    {
        use Notifiable;

        public function routeNotificationForMail(): string
        {
            return '';
        }
    };
    $routedNowhere->setRawAttributes(['email' => 'jane@example.com']);

    expect(UserAttributes::canReceiveMail($plain))->toBeFalse()
        ->and(UserAttributes::canReceiveMail($withoutEmail))->toBeFalse()
        ->and(UserAttributes::canReceiveMail($emptyEmail))->toBeFalse()
        ->and(UserAttributes::canReceiveMail($routedNowhere))->toBeFalse()
        ->and(UserAttributes::canReceiveMail($routed))->toBeTrue()
        ->and(UserAttributes::canReceiveMail($withEmail))->toBeTrue();
});

test('a strict user without an email column cannot receive mail', function () {
    $user = new class extends Model
    {
        use Notifiable;
    };
    $user->setRawAttributes(['id' => 1]);
    $user->exists = true;

    Model::preventAccessingMissingAttributes();

    try {
        expect(UserAttributes::canReceiveMail($user))->toBeFalse();
    } finally {
        Model::preventAccessingMissingAttributes(false);
    }
});

test('a user is told apart by its auth identifier, or else its key', function () {
    $user = new class extends User
    {
        public function getAuthIdentifierName(): string
        {
            return 'uuid';
        }
    };
    $user->setRawAttributes(['id' => 7, 'uuid' => 'a1b2']);
    $model = new class extends Model {};
    $model->setRawAttributes(['id' => 42]);

    expect(UserAttributes::keyOf($user))->toBe('a1b2')
        ->and(UserAttributes::keyOf($model))->toBe('42');
});
