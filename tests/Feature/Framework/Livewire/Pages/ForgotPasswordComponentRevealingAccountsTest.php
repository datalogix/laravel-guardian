<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\ForgotPassword;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\SkipsWithTallkit;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

uses(SkipsWithTallkit::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->passwordReset(revealsAccounts: true)->default()]);
});

test('a fortress revealing accounts tells an unknown identifier', function () {
    $this->skipWithTallkit();

    Livewire::test(ForgotPassword::class)
        ->set('identifier', 'nobody@example.com')
        ->call('submit')
        ->assertRedirect(Guardian::getForgotPasswordFeature()->getUrl());

    expect(session('status'))->toBe(__(Password::INVALID_USER));
    expect(session('status_type'))->toBe('danger');
});
