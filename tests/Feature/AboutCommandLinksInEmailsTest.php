<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Illuminate\Support\Facades\Artisan;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->default(),
        Fortress::make()->admin()->domain('admin.test'),
        // Sends no e-mail.
        Fortress::make()->id('plain')->path('plain')->login(),
    ]);
});

function guardianAbout(): array
{
    Artisan::call('about', ['--only' => 'guardian', '--json' => true]);

    return json_decode(Artisan::output(), true)['guardian'];
}

test('about warns of the links e-mailed on localhost by a fortress without a domain', function (string $url) {
    config(['app.url' => $url]);

    $about = guardianAbout();

    expect($about['fortress_default_links'])->toBe("e-mailed on {$url}: set APP_URL or give it a domain()");
    expect($about)->not->toHaveKey('fortress_admin_links');
    expect($about)->not->toHaveKey('fortress_plain_links');
})->with([
    'localhost' => ['http://localhost'],
    'an address of this machine' => ['http://127.0.0.1:8000'],
    'IPv6' => ['http://[::1]'],
]);

test('about warns of the links built on the host of the request without app.url', function () {
    config(['app.url' => null]);

    expect(guardianAbout()['fortress_default_links'])->toBe('e-mailed on the host of the request: set APP_URL or give it a domain()');
});

test('about does not warn once app.url is the address of the application', function () {
    config(['app.url' => 'https://app.example.com']);

    expect(guardianAbout())->not->toHaveKey('fortress_default_links');
});

test('about does not warn in the local environment', function () {
    $this->app['env'] = 'local';

    expect(guardianAbout())->not->toHaveKey('fortress_default_links');
});
