<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Exceptions\MiddlewareConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Http\Middleware\Authenticate;
use Datalogix\Guardian\Http\Middleware\AuthenticateSession;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

test('get middleware always includes the set up fortress middleware first', function () {
    $fortress = Fortress::make()->id('example');

    expect($fortress->getMiddleware())->toBe([SetUpFortress::class.':example', 'web']);
});

test('the global middleware comes from the config', function (?array $global, array $expected) {
    config(['guardian.middleware' => $global]);

    expect(Fortress::make()->id('example')->getMiddleware())->toBe([SetUpFortress::class.':example', ...$expected]);
})->with([
    'given' => [['web', 'custom-global'], ['web', 'custom-global']],
    'left out' => [[], []],
    'null' => [null, []],
]);

test('presets add no middleware of their own', function (string $preset, string $id) {
    $fortress = Fortress::make()->{$preset}();

    expect($fortress->getMiddleware())->toBe([SetUpFortress::class.":{$id}", 'web']);
    expect($fortress->getAuthenticatedMiddlewareBeforeRequirements())->toBe([Authenticate::class.":{$id}", AuthenticateSession::class.":{$id}"]);
})->with([
    'basic' => ['basic', 'default'],
    'admin' => ['admin', 'admin'],
    'product' => ['product', 'product'],
]);

test('middleware appends to the route middleware stack', function () {
    // "web" is already given by the config, so it is not repeated.
    $fortress = Fortress::make()->id('example')->middleware(['web'])->middleware(['throttle:10,1']);

    expect($fortress->getMiddleware())->toBe([SetUpFortress::class.':example', 'web', 'throttle:10,1']);
});

test('without middleware leaves the global middleware out of one fortress', function () {
    config(['guardian.middleware' => ['web', 'custom-global']]);

    $admin = Fortress::make()->id('admin')->withoutMiddleware(['web'])->middleware(['admin-web']);
    $other = Fortress::make()->id('other');

    expect($admin->getMiddleware())->toBe([SetUpFortress::class.':admin', 'custom-global', 'admin-web']);
    expect($other->getMiddleware())->toBe([SetUpFortress::class.':other', 'web', 'custom-global']);
});

test('without middleware also leaves out the middleware of the fortress', function () {
    $fortress = Fortress::make()->basic()->middleware(['throttle:10,1'])->withoutMiddleware(['throttle:10,1']);

    expect($fortress->getMiddleware())->toBe([SetUpFortress::class.':default', 'web']);
});

test('without middleware accumulates', function () {
    config(['guardian.middleware' => ['web', 'custom-global']]);

    $fortress = Fortress::make()->id('example')->withoutMiddleware(['web'])->withoutMiddleware(['custom-global']);

    expect($fortress->getMiddleware())->toBe([SetUpFortress::class.':example']);
});

test('the set up fortress middleware cannot be left out', function () {
    $fortress = Fortress::make()->id('example')->withoutMiddleware([SetUpFortress::class.':example', 'web']);

    expect($fortress->getMiddleware())->toBe([SetUpFortress::class.':example']);
});

test('authenticated middleware is tracked separately', function () {
    $fortress = Fortress::make()->id('example')->authenticatedMiddleware('throttle', 'throttle:60,1', before: 'authenticated-requirements');

    expect($fortress->getAuthenticatedMiddlewareBeforeRequirements())->toBe([Authenticate::class.':example', AuthenticateSession::class.':example', 'throttle:60,1']);
});

test('the authenticated middleware is not repeated', function () {
    $fortress = Fortress::make()->id('example')
        ->authenticatedMiddleware('again', Authenticate::class, before: 'authenticated-requirements')
        ->authenticatedMiddleware('throttle', 'throttle:60,1', before: 'authenticated-requirements')
        ->authenticatedMiddleware('throttle-again', 'throttle:60,1', before: 'authenticated-requirements');

    expect($fortress->getAuthenticatedMiddlewareBeforeRequirements())->toBe([Authenticate::class.':example', AuthenticateSession::class.':example', 'throttle:60,1']);
});

test('a fortress without a preset still keeps guests out', function () {
    $fortress = Fortress::make()->id('example');

    expect($fortress->getAuthenticatedMiddlewareBeforeRequirements())->toBe([Authenticate::class.':example', AuthenticateSession::class.':example']);
});

test('the authenticated middleware can be left out on purpose', function () {
    $fortress = Fortress::make()->id('example')->withoutMiddleware([AuthenticateSession::class]);

    expect($fortress->getAuthenticatedMiddlewareBeforeRequirements())->toBe([Authenticate::class.':example']);
});

test('middleware with is persistent also registers it with livewire on register', function () {
    $fortress = Fortress::make()->id('persistent-example')
        ->middleware(['custom-persistent'], isPersistent: true);

    (new FortressRegistry)->register($fortress);

    expect(Livewire::getPersistentMiddleware())->toContain('custom-persistent');
    // isPersistent: true still appends to the regular route middleware stack too.
    expect($fortress->getMiddleware())->toContain('custom-persistent');
})->group('livewire');

test('persistent middleware cannot be added once registered', function () {
    $fortress = Fortress::make()->id('late');
    (new FortressRegistry)->register($fortress);

    expect(fn (): Fortress => $fortress->middleware(['custom-persistent'], isPersistent: true))
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::persistentMiddlewareTooLate('late')->getMessage());

    expect($fortress->getMiddleware())->not->toContain('custom-persistent');
});

test('authenticated middleware with is persistent is handed over to livewire too', function () {
    $fortress = Fortress::make()->id('example')->authenticatedMiddleware('custom', 'custom-persistent:admin', before: 'authenticated-requirements', isPersistent: true);

    expect($fortress->getPersistentMiddleware())->toBe(['custom-persistent']);
    expect($fortress->getAuthenticatedMiddlewareBeforeRequirements())->toContain('custom-persistent:admin');
});

test('a persistent middleware given by its alias is handed over as its class', function () {
    Route::aliasMiddleware('persistent-alias', AuthenticateSession::class);

    $fortress = Fortress::make()->persistentMiddleware(['persistent-alias']);

    expect($fortress->getPersistentMiddleware())->toBe([AuthenticateSession::class]);
});

test('a persistent middleware is handed over without its parameters', function () {
    Route::aliasMiddleware('persistent-alias', AuthenticateSession::class);

    $fortress = Fortress::make()->persistentMiddleware([Authenticate::class.':admin', 'persistent-alias:default', Authenticate::class]);

    expect($fortress->getPersistentMiddleware())->toBe([Authenticate::class, AuthenticateSession::class]);
});

test('a persistent middleware group is handed over as the classes it holds', function () {
    Route::aliasMiddleware('persistent-alias', AuthenticateSession::class);
    Route::middlewareGroup('persistent-inner', ['persistent-alias:admin', SetUpFortress::class]);
    Route::middlewareGroup('persistent-group', [Authenticate::class.':admin', 'persistent-inner']);

    $fortress = Fortress::make()->persistentMiddleware(['persistent-group', Authenticate::class]);

    expect($fortress->getPersistentMiddleware())->toBe([Authenticate::class, AuthenticateSession::class, SetUpFortress::class]);
});

test('the authenticated middleware goes after the requirements unless placed before them', function () {
    $fortress = Fortress::make()->id('example')
        ->authenticatedMiddleware('tenant', 'tenant-middleware')
        ->authenticatedMiddleware('subscribed', 'subscribed-middleware', before: 'authenticated-requirements')
        ->authenticatedMiddleware('first', 'first-middleware', after: 'authenticate');

    expect($fortress->getAuthenticatedMiddleware(allowing: ['email-verification']))->toBe([
        Authenticate::class.':example',
        'first-middleware',
        AuthenticateSession::class.':example',
        'subscribed-middleware',
        $fortress->getAuthenticatedRequirementsMiddleware(['email-verification']),
        'tenant-middleware',
    ]);
    expect($fortress->getAuthenticatedMiddlewareBeforeRequirements())->toBe([Authenticate::class.':example', 'first-middleware', AuthenticateSession::class.':example', 'subscribed-middleware']);
});

test('the authenticated middleware of guardian can be removed by name', function () {
    $fortress = Fortress::make()->id('example')->withoutAuthenticatedMiddleware('authenticate-session');

    expect($fortress->getAuthenticatedMiddlewareBeforeRequirements())->toBe([Authenticate::class.':example']);
});

test('the place of the requirements cannot be replaced or removed', function () {
    expect(fn (): Fortress => Fortress::make()->id('example')->authenticatedMiddleware('authenticated-requirements', 'tenant-middleware'))
        ->toThrow(MiddlewareConfigurationException::class, MiddlewareConfigurationException::requirementsReserved('example')->getMessage());
    expect(fn (): Fortress => Fortress::make()->id('example')->withoutAuthenticatedMiddleware('authenticated-requirements'))
        ->toThrow(MiddlewareConfigurationException::class, MiddlewareConfigurationException::requirementsReserved('example')->getMessage());
});

test('an authenticated middleware cannot be placed next to one the fortress never had', function () {
    expect(fn (): Fortress => Fortress::make()->id('example')->authenticatedMiddleware('tenant', 'tenant-middleware', before: 'billing'))
        ->toThrow(MiddlewareConfigurationException::class, MiddlewareConfigurationException::unknownPosition('example', 'tenant', 'billing')->getMessage());
});

test('a persistent authenticated middleware is not a closure', function () {
    expect(fn (): Fortress => Fortress::make()->id('example')->authenticatedMiddleware('tenant', fn (): string => 'tenant-middleware', isPersistent: true))
        ->toThrow(MiddlewareConfigurationException::class, MiddlewareConfigurationException::persistentClosure('example', 'tenant')->getMessage());
});
