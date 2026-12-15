<?php

namespace Datalogix\Guardian\Tests\Feature\Support\Security;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Security\NewPasswordRules;
use Illuminate\Support\Facades\Validator;

test('a plugin rule runs only for a password the other rules accept', function () {
    // Like a plugin asking a service: only a password that could be saved is sent to it.
    $asked = [];
    Guardian::getDefaultFortress()->newPasswordRules('service', function () use (&$asked): array {
        return [function (string $attribute, mixed $value) use (&$asked): void {
            $asked[] = $value;
        }];
    });

    Validator::make(['password' => 'short', 'password_confirmation' => 'short'], NewPasswordRules::forForm())->passes();
    Validator::make(['password' => 'Long-enough-1', 'password_confirmation' => 'Long-enough-1'], NewPasswordRules::forForm())->passes();

    expect($asked)->toBe(['Long-enough-1']);
});

test('a password longer than bcrypt hashes', function (string $driver, array $errors) {
    config(['hashing.driver' => $driver]);
    // 37 characters, 73 bytes.
    $password = str_repeat('é', 36).'1';

    $validator = Validator::make(['password' => $password, 'password_confirmation' => $password], NewPasswordRules::forForm());

    expect($validator->passes())->toBe($errors === []);
    expect($validator->errors()->get('password'))->toBe($errors);
})->with([
    'is refused by bcrypt' => ['bcrypt', fn (): array => [__('The password must not be greater than :max bytes.', ['max' => 72])]],
    'is accepted by argon2id' => ['argon2id', []],
]);

test('a missing confirmation is an error of its own field', function () {
    $validator = Validator::make(['password' => 'Long-enough-1'], NewPasswordRules::forForm());

    expect($validator->errors()->has('password_confirmation'))->toBeTrue();
});
