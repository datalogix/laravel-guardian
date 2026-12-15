<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\UserWithoutEmailVerification;
use Illuminate\Support\Facades\Artisan;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.unverified_users', ['driver' => 'eloquent', 'model' => UserWithoutEmailVerification::class]);
    $app['config']->set('auth.guards.unverified', ['driver' => 'session', 'provider' => 'unverified_users']);
    $app['config']->set('auth.providers.database_users', ['driver' => 'database', 'table' => 'users']);
    $app['config']->set('auth.guards.database', ['driver' => 'session', 'provider' => 'database_users']);

    // The verification is required of a model without it.
    $this->withFortresses(fn (): array => [
        Fortress::make()->product()->default(),
        Fortress::make()->id('unverified')->path('unverified')->guard('unverified')->login()->emailVerification(),
        // Not required: nothing to warn of.
        Fortress::make()->id('optional')->path('optional')->guard('unverified')->login(),
        // No model to tell.
        Fortress::make()->id('database')->path('database')->guard('database')->login()->emailVerification(),
    ]);
});

test('about warns only where the verification required cannot be asked of the users', function () {
    Artisan::call('about', ['--only' => 'guardian', '--json' => true]);
    $about = json_decode(Artisan::output(), true)['guardian'];

    expect($about['fortress_unverified_e-mail_verification'])
        ->toBe('required, but '.UserWithoutEmailVerification::class.' does not implement MustVerifyEmail');
    expect($about)->not->toHaveKey('fortress_product_e-mail_verification');
    expect($about)->not->toHaveKey('fortress_optional_e-mail_verification');
    expect($about)->not->toHaveKey('fortress_database_e-mail_verification');
});
