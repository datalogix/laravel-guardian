<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Actions\UpdatePassword;
use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Events\RevokingAccess;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\UserData;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

class AccessAndDataEventsTest extends TestCase
{
    public function test_a_new_password_revokes_the_access_of_the_others(): void
    {
        Event::fake([RevokingAccess::class]);
        $user = $this->createUser(['password' => Hash::make('secret123')]);
        $this->actingAs($user);

        app(UpdatePassword::class)([
            'current_password' => 'secret123',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        Event::assertDispatched(RevokingAccess::class, fn (RevokingAccess $event) => $event->user->is($user)
            && $event->fortress === Guardian::getDefaultFortress()
            && ! $event->everywhere);
    }

    public function test_signing_out_everywhere_revokes_every_access(): void
    {
        Event::fake([RevokingAccess::class]);
        $user = $this->createUser();

        Guardian::signOutEverywhere($user);

        Event::assertDispatched(RevokingAccess::class, fn (RevokingAccess $event) => $event->user->is($user) && $event->everywhere);
    }

    public function test_a_deleted_user_is_forgotten(): void
    {
        Event::fake([ForgettingUserData::class]);
        $user = $this->createUser();

        $user->delete();

        Event::assertDispatched(ForgettingUserData::class, fn (ForgettingUserData $event) => $event->user->is($user) && ! $event->secretsOnly);
    }

    public function test_only_the_secrets_of_a_user_who_may_come_back_are_forgotten(): void
    {
        Event::fake([ForgettingUserData::class]);
        $user = $this->createUser();

        app(UserData::class)->forgetSecrets($user);

        Event::assertDispatched(ForgettingUserData::class, fn (ForgettingUserData $event) => $event->user->is($user) && $event->secretsOnly);
    }
}
