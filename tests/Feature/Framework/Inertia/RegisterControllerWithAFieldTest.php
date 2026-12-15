<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->inertia()->product()->default()->registrationField('newsletter', ['accepted'])]);
});

test('the fields of the fortress are sent to the page', function () {
    expect($this->inertiaGet('/register')->json('props.fields'))->toBe(['newsletter' => null]);
});

test('the fields of the fortress are validated', function () {
    $this->inertiaPost('/register', $this->registerPayload(['fields' => ['newsletter' => false]]))->assertSessionHasErrors('fields.newsletter');

    $this->assertGuest();
});
