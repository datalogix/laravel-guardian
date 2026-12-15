<?php

namespace Datalogix\Guardian\Tests\Feature\Framework;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\Authenticate;
use Datalogix\Guardian\Support\Routing\Redirector;
use Datalogix\Guardian\Tests\Fixtures\Adapters\UninstalledInertiaAdapter;
use Datalogix\Guardian\Tests\Fixtures\Adapters\UninstalledLivewireAdapter;
use Inertia\Inertia;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $resolver = $app->make(FrameworkResolver::class);
    $resolver->register(new UninstalledLivewireAdapter);
    $resolver->register(new UninstalledInertiaAdapter);

    $this->withFortresses(fn (): array => [
        Fortress::make()
            ->id('default')->default()
            ->middleware(['web'])
            ->authenticatedMiddleware('authenticate', Authenticate::class)
            ->login(routeAction: fn (): string => 'my own login page')
            ->logout(),
    ]);
});

test('the app boots and validates without any front-end', function () {
    app(FortressRegistry::class)->validate();

    expect(Guardian::getDefaultFortress()->getFrameworkAdapter()->isInstalled())->toBeFalse();
});

test('the custom login page is served', function () {
    $this->get(Guardian::getLoginFeature()->getUrl())->assertOk()->assertSee('my own login page');
});

test('the redirector falls back to plain http redirects', function () {
    expect(Redirector::redirect('/somewhere')->getTargetUrl())->toBe(url('/somewhere'));
    expect(Redirector::redirectToLogin()->getTargetUrl())->toBe(Guardian::getLoginFeature()->getUrl());
});

test('logout redirects to the login', function () {
    $this->actingAs($this->createUser());

    $this->post(Guardian::getLogoutFeature()->getUrl())->assertRedirect(Guardian::getLoginFeature()->getUrl());

    $this->assertGuest();
});

test('an inertia request to log out gets a plain redirect without inertia-laravel', function () {
    $this->actingAs($this->createUser());

    $this->post(Guardian::getLogoutFeature()->getUrl(), [], ['X-Inertia' => 'true'])
        ->assertRedirect(Guardian::getLoginFeature()->getUrl());

    $this->assertGuest();
})->skip(class_exists(Inertia::class), 'Only without inertiajs/inertia-laravel.');
