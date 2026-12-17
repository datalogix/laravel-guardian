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

test('the e-mail URL of a page of a fortress without a domain is built on app.url, not on the host of the request', function () {
    requestFromForgedHost();
    $fortress = Guardian::getDefaultFortress();

    expect($fortress->getForgotPasswordFeature()->getEmailUrl())->toBe('https://app.example.com/forgot-password')
        ->and($fortress->getLoginFeature()->getEmailUrl(['plan' => 'pro']))->toBe('https://app.example.com/login?plan=pro')
        ->and($fortress->emailRoute('auth.register'))->toBe('https://app.example.com/register')
        // The other links of the request keep its host.
        ->and($fortress->getForgotPasswordFeature()->getUrl())->toBe('http://evil.test/forgot-password');
});

test('the e-mail URL of a page that is off is null', function () {
    requestFromForgedHost();

    expect(Guardian::getFortress('admin')->getRegisterFeature()->getEmailUrl())->toBeNull();
});

test('the e-mail URL of a fortress is its login page, even for a logged-in user', function () {
    $this->actingAs($this->createUser());
    requestFromForgedHost();

    expect(Guardian::getDefaultFortress()->getEmailUrl())->toBe('https://app.example.com/login');
});

test('the e-mail URL of a fortress without a login page is its path on app.url', function () {
    requestFromForgedHost();

    expect(Fortress::make()->path('portal')->getEmailUrl())->toBe('https://app.example.com/portal')
        ->and(Fortress::make()->path('portal')->domain('portal.test')->getEmailUrl())->toBe('http://portal.test/portal');
});

test('an e-mail URL keeps the path of app.url', function () {
    config(['app.url' => 'http://app.example.com:8080/shop']);
    requestFromForgedHost();

    expect(Guardian::getDefaultFortress()->getForgotPasswordFeature()->getEmailUrl())->toBe('http://app.example.com:8080/shop/forgot-password');
});

test('an e-mail URL is built on the host of the request without app.url', function () {
    config(['app.url' => null]);
    requestFromForgedHost();

    expect(Guardian::getDefaultFortress()->getForgotPasswordFeature()->getEmailUrl())->toBe('http://evil.test/forgot-password')
        ->and(Fortress::make()->path('portal')->getEmailUrl())->toBe('http://evil.test/portal');
});

test('the e-mail URLs of a fortress with a domain are built on its domain', function () {
    requestFromForgedHost();
    $fortress = Guardian::getFortress('admin');

    expect($fortress->getForgotPasswordFeature()->getEmailUrl())->toBe('http://admin.test/admin/forgot-password')
        ->and($fortress->getEmailUrl())->toBe('http://admin.test/admin/login');
});
