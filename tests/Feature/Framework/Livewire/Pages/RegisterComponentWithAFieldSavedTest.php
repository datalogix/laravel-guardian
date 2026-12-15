<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\FillsInRegistration;
use Illuminate\Database\Eloquent\Model;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

uses(FillsInRegistration::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()
        ->registrationField('newsletter', ['accepted'], save: fn (Model $user) => cache(['newsletter' => $user->email]))]);
});

test('submit sends the fields of the fortress to be saved', function () {
    $this->filledInRegistration()
        ->set('fields.newsletter', true)
        ->call('submit')
        ->assertHasNoErrors();

    expect(cache('newsletter'))->toBe('new@example.com');
});
