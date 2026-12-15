<?php

namespace Datalogix\Guardian\Tests\Feature\Exceptions;

use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;

test('invalid carries a login error', function () {
    $exception = LoginException::invalid();

    expect($exception)->toBeInstanceOf(ValidationException::class);
    expect($exception->errors())->toHaveKey('identifier');
    expect($exception->errors()['identifier'])->toBe([__('auth.failed')]);
});

test('a user kept out of logging in reads what a wrong password reads', function () {
    expect(LoginException::cannotAccess()->errors()['identifier'])->toBe([__('auth.failed')]);
});

test('cannot access uses its own translation when the application has one', function (string $exception) {
    Lang::addLines(['auth.cannot_access' => 'This account cannot log in here.'], 'en');

    expect($exception::cannotAccess()->errors()['identifier'])->toBe(['This account cannot log in here.']);
})->with(['logging in' => [LoginException::class], 'registering' => [RegistrationException::class]]);

test('rate limited tells the throttle line of the application', function () {
    $exception = LoginException::rateLimited(90);

    expect($exception->errors()['identifier'])->toBe([__('auth.throttle', ['seconds' => 90, 'minutes' => 2])]);
});

test('rate limited gives the minutes to a line told in minutes', function () {
    Lang::addLines(['auth.throttle' => 'Try again in :minutes minute(s).'], 'en');

    expect(LoginException::rateLimited(61)->errors()['identifier'])->toBe(['Try again in 2 minute(s).']);
});

test('account paused says minute or minutes', function (string $locale, int $seconds, bool $canResetPassword, string $message) {
    app()->setLocale($locale);

    expect(LoginException::accountPaused($seconds, $canResetPassword)->errors()['identifier'])->toBe([$message]);
})->with([
    'en, one minute' => ['en', 30, false, 'Too many failed attempts on this account. Please try again in 1 minute.'],
    'en, one minute, with reset' => ['en', 30, true, 'Too many failed attempts on this account. Please try again in 1 minute, or reset your password to log in now.'],
    'en, minutes, with reset' => ['en', 90, true, 'Too many failed attempts on this account. Please try again in 2 minutes, or reset your password to log in now.'],
    'pt_BR, one minute' => ['pt_BR', 30, false, 'Muitas tentativas sem sucesso nesta conta. Tente novamente em 1 minuto.'],
    'pt_BR, minutes' => ['pt_BR', 300, false, 'Muitas tentativas sem sucesso nesta conta. Tente novamente em 5 minutos.'],
    'pt_BR, one minute, with reset' => ['pt_BR', 30, true, 'Muitas tentativas sem sucesso nesta conta. Tente novamente em 1 minuto ou redefina sua senha para entrar agora.'],
    'pt_BR, minutes, with reset' => ['pt_BR', 90, true, 'Muitas tentativas sem sucesso nesta conta. Tente novamente em 2 minutos ou redefina sua senha para entrar agora.'],
]);

test('the pause rounds the minutes up and never says zero', function (int $seconds, int $minutes) {
    expect(LoginException::accountPaused($seconds, false)->errors()['identifier'])->toBe(
        [trans_choice('Too many failed attempts on this account. Please try again in :minutes minute.|Too many failed attempts on this account. Please try again in :minutes minutes.', $minutes, ['minutes' => $minutes])],
    );
})->with([
    'none left' => [0, 1],
    'less than a minute' => [30, 1],
    'exactly a minute' => [60, 1],
    'a second over a minute' => [61, 2],
    'a minute and a half' => [90, 2],
]);
