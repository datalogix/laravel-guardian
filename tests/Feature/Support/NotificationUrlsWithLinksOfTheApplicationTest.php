<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.passwords.admins', ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(function (): array {
        ResetPassword::createUrlUsing(fn (): string => 'https://app.test/my-own-reset-page');
        VerifyEmail::createUrlUsing(fn (): string => 'https://app.test/my-own-verify-page');

        return [
            Fortress::make()->product()->default(),
            Fortress::make()->admin(),
        ];
    });
});

test('links the application builds itself are kept', function () {
    $user = $this->createUser();

    expect((new ResetPassword('token'))->toMail($user)->actionUrl)->toBe('https://app.test/my-own-reset-page')
        ->and((new VerifyEmail)->toMail($user)->actionUrl)->toBe('https://app.test/my-own-verify-page');
});
