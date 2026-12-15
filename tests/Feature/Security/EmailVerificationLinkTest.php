<?php

namespace Datalogix\Guardian\Tests\Feature\Security;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\LoginResponse;
use Illuminate\Http\Request;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('a link is accepted until the minutes of the config pass', function () {
    config(['auth.verification.expire' => 10]);
    $user = $this->createUser(['email_verified_at' => null]);
    $url = Guardian::getVerifyEmailUrl($user);

    $this->travel(9)->minutes();

    $this->actingAs($user)->get($url)->assertRedirect(Guardian::getUrl());
    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('a link expires after the minutes of the config', function () {
    config(['auth.verification.expire' => 5]);
    $user = $this->createUser(['email_verified_at' => null]);
    $url = Guardian::getVerifyEmailUrl($user);

    $this->travel(6)->minutes();

    $this->actingAs($user)->get($url)->assertForbidden();
    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('a guest is sent to the login page', function () {
    $user = $this->createUser(['email_verified_at' => null]);

    $this->get(Guardian::getVerifyEmailUrl($user))->assertRedirect(url('/login'));

    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('a guest opening the link goes back to it once logged in', function () {
    $user = $this->createUser(['email_verified_at' => null]);
    $url = Guardian::getVerifyEmailUrl($user);

    $this->get($url)->assertRedirect(url('/login'));
    app(Login::class)(['identifier' => $user->email, 'password' => 'password']);

    expect((new LoginResponse)->toResponse(Request::create('/login', 'POST'))->getTargetUrl())->toBe($url);

    $this->get($url)->assertRedirect();
    expect($user->fresh()->email_verified_at)->not->toBeNull();
});
