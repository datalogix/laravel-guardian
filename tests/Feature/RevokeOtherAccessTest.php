<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\ProviderlessGuard;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;

test('it ends the remember me of the other browsers', function () {
    $user = $this->createUser();
    $user->forceFill(['remember_token' => 'before'])->save();

    Guardian::revokeOtherAccess($user);

    expect($user->fresh()->remember_token)->not->toBe('before');
});

test('it lets the plugins revoke the other sessions', function () {
    Event::fake([RevokingAccess::class]);
    $user = $this->createUser();

    Guardian::revokeOtherAccess($user);

    Event::assertDispatched(RevokingAccess::class, fn (RevokingAccess $event): bool => $event->user->is($user) && ! $event->everywhere);
});

test('the session revoking the other access stays logged in', function () {
    $user = $this->createUser();
    $this->actingAs($user);
    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk();

    Guardian::revokeOtherAccess($user);

    $this->get(Guardian::getConfirmPasswordFeature()->getUrl())->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('a guard without a provider has no remember token to rotate', function () {
    $user = $this->createUser();
    $user->forceFill(['remember_token' => 'before'])->save();
    Auth::extend('providerless', fn (): ProviderlessGuard => new ProviderlessGuard($user));
    config(['auth.guards.providerless' => ['driver' => 'providerless']]);
    Guardian::setCurrentFortress(Fortress::make()->basic('providerless')->guard('providerless'));

    Guardian::revokeOtherAccess($user);

    expect($user->fresh()->remember_token)->toBe('before');
});

test('a user that is not a model leaves the plugins nothing to revoke', function () {
    Event::fake([RevokingAccess::class]);
    Auth::extend('providerless', fn (): ProviderlessGuard => new ProviderlessGuard);
    config(['auth.guards.providerless' => ['driver' => 'providerless']]);
    Guardian::setCurrentFortress(Fortress::make()->basic('providerless')->guard('providerless'));

    Guardian::revokeOtherAccess(new GenericUser(['id' => 1, 'name' => 'Ana']));

    Event::assertNotDispatched(RevokingAccess::class);
});
