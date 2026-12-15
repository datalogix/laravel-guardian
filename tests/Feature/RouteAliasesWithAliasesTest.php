<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Controllers\RouteAliasController;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->registration(aliases: ['/sign-up'])->emailVerification(promptAliases: ['verify-email'], isRequired: false)->login(aliases: ['sign-in'])->logout(aliases: ['sign-out'])
            ->passwordReset(forgotPasswordAliases: ['password/forgot'])->passwordConfirmation(aliases: ['password/confirm']),
        Fortress::make()->admin()->login(aliases: ['sign-in']),
    ]);
});

test('an alias redirects to the page keeping the query', function () {
    $this->get('/sign-in?redirect=%2Fplans')->assertStatus(307)->assertRedirect(url('/login').'?redirect=%2Fplans');
    $this->get('/sign-up')->assertStatus(307)->assertRedirect(url('/register'));
});

test('the pages of password reset, e-mail verification and password confirmation take aliases', function () {
    $this->get('/password/forgot')->assertStatus(307)->assertRedirect(url('/forgot-password'));
    $this->get('/verify-email')->assertStatus(307)->assertRedirect(url('/email-verification/prompt'));
    $this->get('/password/confirm')->assertStatus(307)->assertRedirect(url('/confirm-password'));
});

test('an alias follows the path of its fortress', function () {
    $this->get('/admin/sign-in')->assertStatus(307)->assertRedirect(url('/admin/login'));
});

test('an alias of a page takes no posts', function () {
    $this->post('/sign-in')->assertStatus(405);
});

test('the alias of logging out keeps a post a post', function () {
    $this->actingAs($this->createUser());

    $this->post('/sign-out')->assertStatus(307)->assertRedirect(url('/logout'));

    // Only the post that follows the redirect logs out.
    $this->assertAuthenticated();
});

test('an alias is a named route that can be cached', function () {
    $route = Route::getRoutes()->getByName('auth.login.alias.0');

    expect($route->uri())->toBe('sign-in');
    // `route:cache` keeps a controller as it is, not a closure.
    expect($route->getActionName())->toBe(RouteAliasController::class);
});
