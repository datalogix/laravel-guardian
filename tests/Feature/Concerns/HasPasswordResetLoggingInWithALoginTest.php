<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\IdentifierValueMissingException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->identifierType(Identifier::LoginName)]);
});

test('get reset password url uses the configured identifier column', function () {
    $url = Guardian::getResetPasswordUrl('a-token', $this->createUser(['login' => 'jdoe-account']));

    expect(Request::create($url)->query('identifier'))->toBe('jdoe-account');
});

test('get reset password url throws when the identifier value is missing', function () {
    $user = $this->createUser(['login' => null]);

    expect(fn (): ?string => Guardian::getResetPasswordUrl('a-token', $user))
        ->toThrow(IdentifierValueMissingException::class, IdentifierValueMissingException::forUser('default', 'login', $user->getKey())->getMessage());
});

test('get reset password url throws when the identifier value is empty', function () {
    $user = $this->createUser(['login' => '']);

    expect(fn (): ?string => Guardian::getResetPasswordUrl('a-token', $user))
        ->toThrow(IdentifierValueMissingException::class, IdentifierValueMissingException::forUser('default', 'login', $user->getKey())->getMessage());
});

test('get reset password url names a model that is not a user by its key when the identifier value is missing', function () {
    $recipient = new class extends Model
    {
        protected $guarded = [];
    };
    $recipient->forceFill(['id' => 7, 'login' => null]);

    expect(fn (): ?string => Guardian::getResetPasswordUrl('a-token', $recipient))
        ->toThrow(IdentifierValueMissingException::class, IdentifierValueMissingException::forUser('default', 'login', '7')->getMessage());
});

test('get reset password url names what is neither a model nor a user by its class when the identifier value is missing', function () {
    $recipient = new class implements CanResetPassword
    {
        public function getEmailForPasswordReset(): string
        {
            return 'ana@example.com';
        }

        public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void {}
    };

    expect(fn (): ?string => Guardian::getResetPasswordUrl('a-token', $recipient))
        ->toThrow(IdentifierValueMissingException::class, IdentifierValueMissingException::forUser('default', 'login', $recipient::class)->getMessage());
});
