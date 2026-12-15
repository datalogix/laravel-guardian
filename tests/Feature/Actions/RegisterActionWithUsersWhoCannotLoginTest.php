<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;
use Datalogix\Guardian\Tests\Fixtures\Users\DenyingUser;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function ($app) {
    $app['config']->set([
        'auth.providers.denied_users' => ['driver' => 'eloquent', 'model' => DenyingUser::class],
        'auth.guards.denied' => ['driver' => 'session', 'provider' => 'denied_users'],
        'auth.passwords.denied_users' => ['provider' => 'denied_users', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0],
    ]);

    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->guard('denied')->passwordReset(passwordBroker: 'denied_users')]);
});

it('rejects users who cannot access the fortress', function () {
    expect(fn () => app(Register::class)($this->registerPayload()))
        ->toThrow(RegistrationException::class, RegistrationException::cannotAccess()->getMessage());
});
