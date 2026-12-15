<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

test('a blank domain keeps the domains', function (?string $domain) {
    expect(Fortress::make()->domain('shop.test')->domain($domain)->getDomains())->toBe(['shop.test']);
})->with([
    'null' => [null],
    'empty' => [''],
]);

test('the domains are cleared on purpose', function () {
    expect(Fortress::make()->domains(['shop.test', 'shop.example'])->domains([])->getDomains())->toBe([]);
});

test('the domains are kept in lowercase', function () {
    expect(Fortress::make()->domains(['Shop.test', 'ADMIN.shop.test'])->getDomains())->toBe(['shop.test', 'admin.shop.test']);
});

test('route name has no domain prefix with one domain', function () {
    $fortress = Fortress::make()->id('default')->default()->domain('shop.test');

    expect($fortress->generateRouteName('auth.login'))->toBe('auth.login');
});

test('route name is prefixed by domain with multiple domains', function () {
    $fortress = Fortress::make()->id('default')->default()->domains(['one.test', 'two.test']);

    expect($fortress->generateRouteName('auth.login', domain: 'one.test'))->toBe('one.test.auth.login');
});

test('route name falls back to the current domain when none is given', function () {
    $fortress = Fortress::make()->id('default')->default()->domains(['one.test', 'two.test']);

    Guardian::setCurrentDomain('two.test');

    expect($fortress->generateRouteName('auth.login'))->toBe('two.test.auth.login');
});

test('route name uses the first domain from a host of another fortress', function () {
    $fortress = Fortress::make()->id('default')->default()->domains(['one.test', 'two.test']);

    Guardian::setCurrentDomain('admin.test');

    expect($fortress->generateRouteName('auth.login'))->toBe('one.test.auth.login');
});

test('the domain of a route group of another fortress is not used for the route name', function () {
    $fortress = Fortress::make()->id('default')->default()->domains(['one.test', 'two.test']);
    $name = null;

    Route::domain('admin.test')->group(function () use ($fortress, &$name): void {
        $name = $fortress->generateRouteName('auth.login');
    });

    expect($name)->toBe('one.test.auth.login');
});

test('a domain given in mixed case is found from the host of the request', function () {
    $fortress = Fortress::make()->id('default')->default()->domains(['Two.test', 'One.test']);

    Guardian::setCurrentDomain('one.test');

    expect($fortress->generateRouteName('auth.login'))->toBe('one.test.auth.login');
});

test('generate route name prefixes non default fortresses', function () {
    $default = Fortress::make()->id('default')->default();
    $secondary = Fortress::make()->id('secondary');

    expect($default->generateRouteName('auth.login'))->toBe('auth.login');
    expect($secondary->generateRouteName('auth.login'))->toBe('guardian.secondary.auth.login');
});

test('the path is kept without slashes around it', function () {
    expect(Fortress::make()->path('/area/admin/')->getPath())->toBe('area/admin');
    expect(Fortress::make()->path('/')->getPath())->toBe('');
});

test('without the login page the url of a guest is the fallback page', function () {
    $fortress = Fortress::make()->basic()->login(false)->fallbackLoginUrl('link', fn (): UrlGenerator|string => url('/link-login'));

    expect($fortress->getUrl())->toBe(url('/link-login'));
});

test('the url on the domain of the fortress keeps the port of the request', function (string $requestUrl, string $expected) {
    $this->app->instance('request', Request::create($requestUrl));

    expect(Fortress::make()->path('area')->domain('shop.test')->getUrl())->toBe($expected);
})->with([
    'http on its default port' => ['http://localhost/', 'http://shop.test/area'],
    'https on its default port' => ['https://localhost/', 'https://shop.test/area'],
    'http on another port' => ['http://localhost:8000/', 'http://shop.test:8000/area'],
    'https on the http port' => ['https://localhost:80/', 'https://shop.test:80/area'],
]);

test('home url defaults to the fortress path url', function () {
    $fortress = Fortress::make()->path('dashboard');

    expect($fortress->getHomeUrl())->toBe(url('dashboard'));
});

test('home url can be overridden with a string or closure', function () {
    expect(Fortress::make()->homeUrl('https://example.com/home')->getHomeUrl())->toBe('https://example.com/home');
    expect(Fortress::make()->homeUrl(fn (): string => 'https://closure.example.com')->getHomeUrl())->toBe('https://closure.example.com');
});

test('home url null keeps it and it is cleared on purpose', function () {
    $fortress = Fortress::make()->path('area')->homeUrl('/dashboard')->homeUrl(null);

    expect($fortress->getHomeUrl())->toBe('/dashboard');
    expect($fortress->withoutHomeUrl()->getHomeUrl())->toBe(url('area'));
});

test('a home url closure returning null falls back to the url of the fortress', function () {
    $fortress = Fortress::make()->path('area')->homeUrl(fn (): null => null);

    expect($fortress->getHomeUrl())->toBe(url('area'));
});

test('the home url closure gets the fortress', function () {
    $fortress = Fortress::make()->id('members')->homeUrl(fn (Fortress $fortress): UrlGenerator|string => url("/{$fortress->getId()}/home"));

    expect($fortress->getHomeUrl())->toBe(url('/members/home'));
});

test('the home url of a logged in user is on the domain of the fortress', function () {
    $fortress = Fortress::make()->basic()->path('area')->domain('Shop.test');
    $this->actingAs($this->createUser());

    expect($fortress->getHomeUrl())->toBe('http://shop.test/area');
});

test('the home url is on the domain of the request among those of the fortress', function () {
    $fortress = Fortress::make()->basic()->domains(['one.test', 'two.test']);
    $this->actingAs($this->createUser());

    Guardian::setCurrentDomain('two.test');
    expect($fortress->getHomeUrl())->toBe('http://two.test');

    // From another host, like a queued e-mail, the first domain.
    Guardian::setCurrentDomain('other.test');
    expect($fortress->getHomeUrl())->toBe('http://one.test');
});

test('the home url stays on the host of the request without a domain', function () {
    $this->actingAs($this->createUser());

    expect(Fortress::make()->basic()->path('area')->getHomeUrl())->toBe(url('area'));
});
