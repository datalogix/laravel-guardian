<?php

namespace Datalogix\Guardian\Tests\Feature\Exceptions;

use Datalogix\Guardian\Exceptions\RegistrationException;
use Illuminate\Validation\ValidationException;

test('rate limited tells the seconds under identifier', function () {
    $exception = RegistrationException::rateLimited(30);

    expect($exception)->toBeInstanceOf(ValidationException::class);
    expect($exception->errors()['identifier'])->toBe(['Too many attempts. Please try again in 30 seconds.']);
});

test('rate limited says second or seconds and never zero', function () {
    expect(RegistrationException::rateLimited(1)->errors()['identifier'])->toBe(['Too many attempts. Please try again in 1 second.']);
    expect(RegistrationException::rateLimited(0)->errors()['identifier'])->toBe(['Too many attempts. Please try again in 1 second.']);

    app()->setLocale('pt_BR');

    expect(RegistrationException::rateLimited(1)->errors()['identifier'])->toBe(['Muitas tentativas. Tente novamente em 1 segundo.']);
    expect(RegistrationException::rateLimited(30)->errors()['identifier'])->toBe(['Muitas tentativas. Tente novamente em 30 segundos.']);
});

test('already taken tells the field by its label', function () {
    expect(RegistrationException::alreadyTaken('identifier', 'CPF')->errors()['identifier'])->toBe([__('validation.unique', ['attribute' => 'CPF'])]);
    expect(RegistrationException::alreadyTaken('email', __('Email'))->errors())->toHaveKey('email');
});

test('unable to register asks to try again later', function () {
    expect(RegistrationException::unableToRegister()->errors()['identifier'])->toBe(['We could not create your account. Please try again later.']);
});

test('a user kept out of registering reads that the account could not be created', function () {
    expect(RegistrationException::cannotAccess()->errors())->toBe(RegistrationException::unableToRegister()->errors());
});
