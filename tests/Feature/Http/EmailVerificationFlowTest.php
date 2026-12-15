<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('the prompt is shown to unverified users', function () {
    $user = $this->createUser(['email_verified_at' => null]);

    $this->actingAs($user)->get(Guardian::getEmailVerificationPromptUrl())->assertOk();
});

test('a valid signed link verifies the email', function () {
    Event::fake([Verified::class]);

    $user = $this->createUser(['email_verified_at' => null]);
    $url = Guardian::getVerifyEmailUrl($user);

    $response = $this->actingAs($user)->get($url);

    $response->assertRedirect(Guardian::getUrl());
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    Event::assertDispatched(Verified::class);
});

test('an invalid hash is rejected', function () {
    $user = $this->createUser(['email_verified_at' => null]);
    $url = Guardian::getVerifyEmailUrl($user, ['hash' => sha1('wrong-email')]);

    $response = $this->actingAs($user)->get($url);

    $response->assertForbidden();
    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('an unsigned link is rejected', function () {
    $user = $this->createUser(['email_verified_at' => null]);

    $response = $this->actingAs($user)->get(Str::before(Guardian::getVerifyEmailUrl($user), '?'));

    $response->assertForbidden();
});

test('the link of another user is refused', function () {
    $user = $this->createUser(['email_verified_at' => null]);
    $other = $this->createUser(['email_verified_at' => null, 'email' => 'other@example.com']);

    $this->actingAs($user)->get(Guardian::getVerifyEmailUrl($other))->assertForbidden();

    expect($other->fresh()->email_verified_at)->toBeNull()
        ->and($user->fresh()->email_verified_at)->toBeNull();
});

test('the link of a user already verified does not verify again', function () {
    Event::fake([Verified::class]);

    $user = $this->createUser(['email_verified_at' => now()->subDay()]);
    $verifiedAt = $user->email_verified_at;

    $this->actingAs($user)->get(Guardian::getVerifyEmailUrl($user))->assertRedirect();

    Event::assertNotDispatched(Verified::class);
    expect($user->fresh()->email_verified_at)->toEqual($verifiedAt);
});
