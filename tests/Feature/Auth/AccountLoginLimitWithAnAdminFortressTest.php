<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Security\AccountLoginLimiter;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.passwords.admins', ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->login(maxAttemptsPerAccount: 3),
        Fortress::make()->admin()->guard('admin')->passwordReset(passwordBroker: 'admins')->login(maxAttemptsPerAccount: 3),
    ]);
});

beforeEach(function () {
    Event::fake([AccountEventRecorded::class]);
});

test('a new password leaves the failures of an admin with the same login', function () {
    Schema::create('admins', function (Blueprint $table): void {
        $table->id();
        $table->string('email');
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });
    $customer = $this->createUser(['email' => 'jane@example.com']);
    $admin = Admin::create(['email' => 'jane@example.com', 'password' => 'x']);
    $limiter = app(AccountLoginLimiter::class);
    $fortress = Guardian::getFortress('admin');
    // Both keys: the second would keep the pause on its own, hiding a cleared first one.
    $keys = $limiter->keys($fortress, 'jane@example.com', $admin);
    $limiter->reserve($fortress, $keys);
    $customerKeys = $limiter->keys(Guardian::getDefaultFortress(), 'jane@example.com', $customer);
    $limiter->reserve(Guardian::getDefaultFortress(), $customerKeys);

    $limiter->clearAllFailures($customer);

    expect(array_map(fn (string $key) => RateLimiter::attempts($key), $customerKeys))->toBe([0, 0]);
    expect(array_map(fn (string $key) => RateLimiter::attempts($key), $keys))->toBe([1, 1]);
});
