<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Exceptions\PasswordConfirmationConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->guard('admin')->passwordConfirmation(false),
    ]);
});

test('a fortress without the page to confirm fails rather than sending the user away', function () {
    Route::middleware(['web', RequirePassword::class.':admin'])->get('/admin/billing', fn (): string => 'billing');

    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/admin/billing'))->toThrow(
        PasswordConfirmationConfigurationException::class,
        PasswordConfirmationConfigurationException::missing('admin', RequirePassword::class)->getMessage(),
    );
});
