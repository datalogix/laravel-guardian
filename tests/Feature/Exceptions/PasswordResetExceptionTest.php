<?php

namespace Datalogix\Guardian\Tests\Feature\Exceptions;

use Datalogix\Guardian\Exceptions\PasswordResetException;
use Illuminate\Validation\ValidationException;

test('for status translates the password broker status', function () {
    $exception = PasswordResetException::forStatus('passwords.token');

    expect($exception)->toBeInstanceOf(ValidationException::class);
    expect($exception->errors()['identifier'])->toBe([__('passwords.token')]);
});

test('rate limited tells the seconds under identifier', function () {
    $exception = PasswordResetException::rateLimited(45);

    expect($exception->errors()['identifier'])->toBe(['Too many attempts. Please try again in 45 seconds.']);
});
