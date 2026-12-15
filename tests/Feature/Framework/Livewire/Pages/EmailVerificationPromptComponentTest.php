<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\EmailVerificationPrompt;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Responses\EmailVerificationPromptResponse;
use Datalogix\Guardian\Tests\Concerns\SkipsWithTallkit;
use Datalogix\Guardian\Tests\Fixtures\Users\NonEloquentUnverifiedUser;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

uses(SkipsWithTallkit::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('asking again once verified elsewhere goes on to the intended page', function () {
    Notification::fake();
    $user = $this->createUser(['email_verified_at' => null]);
    $this->actingAs($user);
    $component = Livewire::test(EmailVerificationPrompt::class);
    $user->markEmailAsVerified();
    session()->put('url.intended', url('/settings'));

    $component->call('submit')->assertRedirect(url('/settings'));

    Notification::assertNothingSent();
});

test('submit resends the verification notification', function () {
    $this->skipWithTallkit();

    Notification::fake();

    $this->actingAs($this->createUser(['email_verified_at' => null]));

    Livewire::test(EmailVerificationPrompt::class)->call('submit');

    Notification::assertSentTimes(VerifyEmail::class, 1);
});

test('asking again too soon tells how long to wait', function () {
    $this->skipWithTallkit();

    Notification::fake();
    $this->actingAs($this->createUser(['email_verified_at' => null]));
    $component = Livewire::test(EmailVerificationPrompt::class);

    for ($i = 0; $i < Guardian::getEmailVerificationPromptFeature()->getMaxAttempts(); $i++) {
        $component->call('submit');
    }

    $parameters = null;
    $this->app->bind(EmailVerificationPromptResponse::class, function ($app, array $given) use (&$parameters): EmailVerificationPromptResponse {
        $parameters = $given;

        return new EmailVerificationPromptResponse(...$given);
    });

    $component->call('submit');

    expect($parameters['wasSent'])->toBeFalse();
    expect($parameters['retryAfterSeconds'])->toBeGreaterThan(0);
    expect($parameters['retryAfterSeconds'])->toBeLessThanOrEqual(60);
    Notification::assertSentTimes(VerifyEmail::class, Guardian::getEmailVerificationPromptFeature()->getMaxAttempts());
});

test('a user with nothing to verify is sent on', function () {
    $user = new class extends Model implements AuthenticatableContract
    {
        use Authenticatable;

        protected $table = 'users';

        protected $guarded = [];
    };
    $user->forceFill(['name' => 'X', 'email' => 'notmustverify@example.com', 'password' => 'x'])->save();

    $this->actingAs($user);

    session()->put('url.intended', url('/settings'));

    // Its model has no `MustVerifyEmail`: the prompt would send nothing and never let it go.
    Livewire::test(EmailVerificationPrompt::class)->assertRedirect(url('/settings'));
});

test('a verified user goes on to the intended page', function () {
    $this->actingAs($this->createUser(['email_verified_at' => now()]));
    session()->put('url.intended', url('/settings'));

    Livewire::test(EmailVerificationPrompt::class)->assertRedirect(url('/settings'));
});

test('a user of a provider that is not eloquent is told the link was not sent', function () {
    $this->skipWithTallkit();

    $this->actingAs(new NonEloquentUnverifiedUser);
    $parameters = null;
    $this->app->bind(EmailVerificationPromptResponse::class, function ($app, array $given) use (&$parameters): EmailVerificationPromptResponse {
        $parameters = $given;

        return new EmailVerificationPromptResponse(...$given);
    });

    Livewire::test(EmailVerificationPrompt::class)->call('submit')->assertOk()->assertNoRedirect();

    expect($parameters)->toBe(['wasSent' => false]);
});
