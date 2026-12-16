<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Http\Middleware\Authenticate;
use Datalogix\Guardian\Http\Middleware\AuthenticateSession;
use Datalogix\Guardian\Http\Middleware\EnsureAuthenticatedRequirements;
use Datalogix\Guardian\Http\Middleware\RequirePassword;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Livewire\Livewire;

test('the adapter is registered in the framework resolver', function () {
    $adapter = app(FrameworkResolver::class)->adapter(Framework::Livewire);

    expect($adapter)->toBeInstanceOf(LivewireAdapter::class);
    expect(app(LivewireAdapter::class))->toBe($adapter);
});

test('the middleware livewire must keep on updates is registered', function () {
    $persistent = Livewire::getPersistentMiddleware();

    expect($persistent)->toContain(Authenticate::class);
    expect($persistent)->toContain(AuthenticateSession::class);
    expect($persistent)->toContain(SetUpFortress::class);
    expect($persistent)->toContain(EnsureAuthenticatedRequirements::class);
    expect($persistent)->toContain(RequirePassword::class);
})->group('livewire');
