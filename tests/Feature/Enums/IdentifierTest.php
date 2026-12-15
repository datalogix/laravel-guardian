<?php

namespace Datalogix\Guardian\Tests\Feature\Enums;

use Datalogix\Guardian\Enums\Identifier;
use Illuminate\Support\Facades\Validator;

test('the rules of each identifier', function () {
    expect(Identifier::Email->rules())->toBe(['required', 'string', 'email', 'max:255']);
    expect(Identifier::LoginName->rules())->toBe(['required', 'string', 'min:5', 'max:255']);
    expect(Identifier::Username->rules())->toBe(['required', 'string', 'min:5', 'max:20', 'alpha_num:ascii']);
});

test('a username takes only ascii letters', function () {
    // The "о" is Cyrillic: it would pass for another user's name.
    $validator = Validator::make(['login' => 'jоhndoe'], ['login' => Identifier::Username->rules()]);

    expect($validator->fails())->toBeTrue();
});

test('normalizing leaves anything but a string and gives the same value twice', function () {
    foreach (Identifier::cases() as $key) {
        expect($key->normalize(null))->toBeNull();
        expect($key->normalize(123))->toBe(123);
        expect($key->normalize(['A']))->toBe(['A']);
        expect($key->normalize($key->normalize(' John@Example.com ')))->toBe($key->normalize(' John@Example.com '));
    }
});

test('normalizing trims unicode spaces too', function () {
    foreach (Identifier::cases() as $key) {
        expect($key->normalize("\u{00A0}John@Example.com\u{200B} "))->toBe('john@example.com');
    }
});

test('each identifier tells the forgot password page what to enter in the language of the reader', function () {
    expect(Identifier::Email->forgotPasswordDescription())->toBe("Enter your email address and we'll send you a password reset link.");
    expect(Identifier::LoginName->forgotPasswordDescription())->toBe("Enter your login and we'll send you a password reset link.");
    expect(Identifier::Username->forgotPasswordDescription())->toBe("Enter your username and we'll send you a password reset link.");

    app()->setLocale('pt_BR');

    expect(Identifier::Email->forgotPasswordDescription())->toBe('Informe seu e-mail e enviaremos um link para redefinir sua senha.');
});

test('only an e-mail cannot be made up', function () {
    expect(Identifier::Email->canBeGenerated())->toBeFalse();
    expect(Identifier::LoginName->canBeGenerated())->toBeTrue();
    expect(Identifier::Username->canBeGenerated())->toBeTrue();
});

test('the field tells the pages how to show it', function (Identifier $identifier, array $field) {
    expect($identifier->field())->toBe($field);
})->with([
    'email' => [Identifier::Email, ['type' => 'email', 'inputmode' => 'email', 'autocomplete' => 'username', 'placeholder' => 'email@example.com', 'mask' => null]],
    'login' => [Identifier::LoginName, ['type' => 'text', 'inputmode' => 'text', 'autocomplete' => 'username', 'placeholder' => null, 'mask' => null]],
    'username' => [Identifier::Username, ['type' => 'text', 'inputmode' => 'text', 'autocomplete' => 'username', 'placeholder' => null, 'mask' => null]],
]);

test('identifiers are normalized', function (Identifier $key, string $typed, string $normalized) {
    expect($key->normalize($typed))->toBe($normalized);
})->with([
    'e-mail with capitals and spaces' => [Identifier::Email, ' Foo@Example.COM ', 'foo@example.com'],
    'username with capitals' => [Identifier::Username, 'JohnDoe', 'johndoe'],
    'login with spaces and capitals' => [Identifier::LoginName, ' MyLogin ', 'mylogin'],
]);
