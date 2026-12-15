<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.passwords.admins', ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(fn (): array => [Fortress::make()->product()->default(), Fortress::make()->admin()->guard('admin')->passwordReset(passwordBroker: 'admins')]);
});

test('an e-mail sent from the fortress of another model links to one of the model of the user', function () {
    $customer = $this->createUser();
    Guardian::setCurrentFortress(Guardian::getFortress('admin'));

    $url = (new ResetPassword('token'))->toMail($customer)->actionUrl;

    expect(Request::create($url)->path())->toBe(Request::create(Guardian::getFortress('product')->getResetPasswordUrl('token', $customer))->path());
});
