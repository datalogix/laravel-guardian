<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\ConfirmPasswordResponse;
use Datalogix\Guardian\Http\Responses\EmailVerificationPromptResponse;
use Datalogix\Guardian\Http\Responses\ForgotPasswordResponse;
use Datalogix\Guardian\Http\Responses\LoginResponse;
use Datalogix\Guardian\Http\Responses\RegisterResponse;
use Datalogix\Guardian\Http\Responses\VerifyEmailResponse;
use Datalogix\Guardian\Tests\Concerns\SkipsWithTallkit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

uses(SkipsWithTallkit::class);

test('the login and register responses are bound apart', function () {
    $login = new class extends LoginResponse {};
    app()->instance(LoginResponse::class, $login);

    expect(app(LoginResponse::class))->toBe($login);
    expect(app(RegisterResponse::class))->toBeInstanceOf(RegisterResponse::class)->not->toBe($login);
});

test('the email verification prompt response tells how long to wait when throttled', function () {
    $this->skipWithTallkit();

    expect((new EmailVerificationPromptResponse(false, retryAfterSeconds: 30))->toResponse(Request::create('/')))->toBeNull()
        ->and(session('status'))->toBe('Too many attempts. Please try again in 30 seconds.');
});

test('the email verification prompt response never tells to wait 0 seconds', function () {
    $this->skipWithTallkit();

    (new EmailVerificationPromptResponse(false, retryAfterSeconds: 0))->toResponse(Request::create('/'));

    expect(session('status'))->toBe('Too many attempts. Please try again in 1 second.');
});

test('the email verification prompt response tells the wait in the language of the user', function () {
    $this->skipWithTallkit();

    app()->setLocale('pt_BR');

    expect((new EmailVerificationPromptResponse(false, retryAfterSeconds: 1))->toResponse(Request::create('/')))->toBeNull()
        ->and(session('status'))->toBe('Muitas tentativas. Tente novamente em 1 segundo.');
});

test('the forgot password response flashes the status and redirects', function () {
    $this->skipWithTallkit();

    $response = (new ForgotPasswordResponse(Password::RESET_LINK_SENT))->toResponse(Request::create('/'));

    expect(session('status'))->toBe(__(Password::RESET_LINK_SENT))
        ->and($response->getTargetUrl())->toBe(Guardian::getForgotPasswordFeature()->getUrl());
});

test('the response goes to the intended page or else to the fortress', function (string $response) {
    expect((new $response)->toResponse(Request::create('/'))->getTargetUrl())->toBe(Guardian::getUrl());

    session()->put('url.intended', url('/billing'));

    expect((new $response)->toResponse(Request::create('/'))->getTargetUrl())->toBe(url('/billing'));
})->with(['confirm password' => [ConfirmPasswordResponse::class], 'verify email' => [VerifyEmailResponse::class]]);

test('the forgot password response tells the kind of its status', function (string $status, string $type) {
    $this->skipWithTallkit();

    (new ForgotPasswordResponse($status))->toResponse(Request::create('/'));

    expect(session('status_type'))->toBe($type);
})->with([
    'a link sent' => [Password::RESET_LINK_SENT, 'success'],
    'a link throttled' => [Password::RESET_THROTTLED, 'danger'],
    'an account not found' => [Password::INVALID_USER, 'danger'],
]);
