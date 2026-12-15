<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()
        ->registrationField('password', ['string'])
        ->registrationField('email', ['string'])]);
});

test('a field named like a credential column does not overwrite it', function () {
    app(Register::class)($this->registerPayload([
        'identifier' => 'New@Example.com',
        'fields' => ['password' => 'plain-text', 'email' => 'Other@Example.com'],
    ]));

    $user = DB::table('users')->sole();

    expect($user->email)->toBe('new@example.com')
        ->and(Hash::check('Password123!', $user->password))->toBeTrue();
});
