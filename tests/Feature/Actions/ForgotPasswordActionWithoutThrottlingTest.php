<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Fortress;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->passwordReset(forgotPasswordMaxAttempts: false)]);
});

test('neither the identifier nor the ip is limited when throttling is off', function () {
    Notification::fake();

    for ($i = 0; $i < 60; $i++) {
        expect(app(ForgotPassword::class)(['identifier' => $i % 2 ? 'same@example.com' : "other{$i}@example.com"]))->toBe(ForgotPassword::GENERIC_STATUS);
    }
});
