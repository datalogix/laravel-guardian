<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\ForgotPassword as ForgotPasswordAction;
use Datalogix\Guardian\Framework\Livewire\Pages\ForgotPassword;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\SkipsWithTallkit;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

pest()->group('livewire');

uses(SkipsWithTallkit::class);

test('submit sends a reset link', function () {
    $this->skipWithTallkit();

    Notification::fake();

    $user = $this->createUser();

    Livewire::test(ForgotPassword::class)
        ->set('identifier', $user->email)
        ->call('submit')
        ->assertRedirect(Guardian::getForgotPasswordFeature()->getUrl());

    Notification::assertSentTo($user, ResetPassword::class);
});

test('submit gives the same answer for an unknown identifier', function () {
    $this->skipWithTallkit();

    Notification::fake();

    Livewire::test(ForgotPassword::class)
        ->set('identifier', 'nobody@example.com')
        ->call('submit')
        ->assertHasNoErrors();

    expect(session('status'))->toBe(__(ForgotPasswordAction::GENERIC_STATUS));
    Notification::assertNothingSent();
});
