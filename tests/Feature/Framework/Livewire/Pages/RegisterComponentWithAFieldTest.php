<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\FillsInRegistration;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire');

uses(FillsInRegistration::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->registrationField('newsletter', ['accepted'])]);
});

test('submit validates the fields of the fortress', function () {
    $this->filledInRegistration()
        ->assertSet('fields', ['newsletter' => null])
        ->set('fields.newsletter', false)
        ->call('submit')
        ->assertHasErrors('fields.newsletter');
});
