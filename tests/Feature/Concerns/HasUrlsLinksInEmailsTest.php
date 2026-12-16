<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('app.url', 'https://app.example.com');

    $this->withFortresses(fn (): array => [
        Fortress::make()->product()->default(),
        Fortress::make()->admin()->domain('admin.test'),
    ]);
});

// Like a request for a password reset sent with a forged `Host` header.
function requestFromForgedHost(): void
{
    app('url')->setRequest(Request::create('http://evil.test/forgot-password'));
}

test('the reset link of a fortress without a domain is built on app.url, not on the host of the request', function () {
    $user = $this->createUser();
    requestFromForgedHost();

    $url = Guardian::getResetPasswordUrl('the-token', $user);

    expect($url)->toStartWith('https://app.example.com/reset-password/the-token?')
        // The other links of the request keep its host.
        ->and(url('/home'))->toBe('http://evil.test/home');

    // Its signature holds on the host of the application.
    $this->get($url)->assertOk();
});

test('the verify link of a fortress without a domain is built on app.url, not on the host of the request', function () {
    $user = $this->createUser(['email_verified_at' => null]);
    requestFromForgedHost();

    $url = Guardian::getVerifyEmailUrl($user);

    expect($url)->toStartWith('https://app.example.com/email-verification/verify/');

    $this->actingAs($user)->get($url)->assertRedirect();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('a signed link keeps the path of app.url', function () {
    config(['app.url' => 'http://app.example.com:8080/shop']);
    requestFromForgedHost();

    expect(Guardian::getDefaultFortress()->signedRoute('auth.password.reset', ['identifier' => 'john@example.com', 'token' => 'abc']))
        ->toStartWith('http://app.example.com:8080/shop/reset-password/abc?');
});

test('a signed link is built on the host of the request without app.url', function () {
    config(['app.url' => null]);
    requestFromForgedHost();

    expect(Guardian::getResetPasswordUrl('the-token', $this->createUser()))->toStartWith('http://evil.test/reset-password/the-token?');
});

test('the links of a fortress with a domain are built on its domain', function () {
    requestFromForgedHost();

    expect(Guardian::getFortress('admin')->getResetPasswordUrl('the-token', $this->createUser()))->toStartWith('http://admin.test/admin/reset-password/the-token?');
});
