<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Middleware\TrustHosts;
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

test('about warns of the links of a fortress that sends e-mails from any host', function () {
    $about = guardianAbout();

    expect($about['fortress_default_links'])->toBe('built on any host: give it a domain() or configure trustHosts()');
    expect($about)->not->toHaveKey('fortress_admin_links');
    expect($about)->not->toHaveKey('fortress_plain_links');
});

test('about does not warn once the hosts are trusted', function () {
    $this->app->make(Kernel::class)->pushMiddleware(TrustHosts::class);

    expect(guardianAbout())->not->toHaveKey('fortress_default_links');
});
