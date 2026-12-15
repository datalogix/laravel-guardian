<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\AbstractAuthenticationStep;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.passwords.admins', ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(fn (): array => [Fortress::make()->basic(), Fortress::make()->admin()->guard('admin')->passwordReset(passwordBroker: 'admins')]);
});

test('its user is found by the provider of its own fortress', function () {
    Schema::create('admins', function (Blueprint $table): void {
        $table->id();
        $table->string('email');
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });
    $this->createUser();
    $admin = Admin::create(['email' => 'admin@example.com', 'password' => 'x']);
    $fortress = Guardian::getFortress('admin');
    $fortress->authenticationStep('defaults', $step = new class($fortress) extends AbstractAuthenticationStep
    {
        public function isRequired(LoginAttempt $login): bool
        {
            return true;
        }

        public function getResponse(): string
        {
            return '';
        }

        public function clear(): void {}
    });

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($admin), fortress: $fortress);

    expect($admin->is($step->resolveUser()))->toBeTrue();
});
