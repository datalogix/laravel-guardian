<?php

namespace Datalogix\Guardian\Tests\Feature\Exceptions;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Illuminate\Validation\ValidationException;

test('a wrong password tells auth password', function () {
    $exception = PasswordConfirmationException::invalid();

    expect($exception)->toBeInstanceOf(ValidationException::class);
    expect($exception->errors()['password'])->toBe([__('auth.password')]);
});

test('rate limited tells the seconds under password', function () {
    $exception = PasswordConfirmationException::rateLimited(20);

    expect($exception->errors()['password'])->toBe(['Too many attempts. Please try again in 20 seconds.']);
});

test('a subclass of a plugin gets its own class from the factories', function () {
    $subclass = (new class(validator([], [])) extends PasswordConfirmationException {})::class;

    expect($subclass::invalid())->toBeInstanceOf($subclass);
    expect($subclass::rateLimited(20))->toBeInstanceOf($subclass);
});
