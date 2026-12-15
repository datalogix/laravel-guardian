<?php

namespace Datalogix\Guardian\Tests\Feature\Exceptions;

use Datalogix\Guardian\Exceptions\PasswordChangeException;
use Illuminate\Validation\ValidationException;

test('the new password must differ from the current one', function () {
    $exception = PasswordChangeException::samePassword();

    expect($exception)->toBeInstanceOf(ValidationException::class);
    expect($exception->errors()['password'])->toBe(['The new password must be different from the current one.']);
});

test('rate limited on the field given', function () {
    expect(PasswordChangeException::rateLimited(20)->errors()['password'])->toBe(['Too many attempts. Please try again in 20 seconds.']);
    expect(PasswordChangeException::rateLimited(20, 'current_password')->errors())->toHaveKey('current_password');
});

test('a subclass of a plugin gets its own class from the factories', function () {
    $subclass = (new class(validator([], [])) extends PasswordChangeException {})::class;

    expect($subclass::samePassword())->toBeInstanceOf($subclass);
    expect($subclass::rateLimited(20))->toBeInstanceOf($subclass);
});
