<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;
use Illuminate\Support\Facades\DB;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->registrationField('name', ['string'])]);
});

test('a field named like another attribute of the form does not overwrite it', function () {
    app(Register::class)($this->registerPayload(['name' => 'New User', 'fields' => ['name' => 'Someone Else']]));

    expect(DB::table('users')->sole()->name)->toBe('New User');
});
