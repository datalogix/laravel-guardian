<?php

namespace Datalogix\Guardian\Tests\Feature\Framework;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Inertia\Controllers\LoginController;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire', 'inertia');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->livewire()->basic(),
        Fortress::make()->inertia()->admin(),
    ]);
});

test('each fortress routes to its own front-end', function () {
    expect(Route::getRoutes()->getByName('auth.login')->getActionName())->toBe(Login::class);
    expect(Route::getRoutes()->getByName('guardian.admin.auth.login')->getActionName())->toBe(LoginController::class);
    expect(Route::getRoutes()->getByName('guardian.admin.auth.login.submit'))->not->toBeNull();
    expect(Route::getRoutes()->getByName('auth.login.submit'))->toBeNull();
});

test('the livewire fortress renders a livewire page', function () {
    $this->get('/login')->assertOk()->assertSee('wire:', false);
});

test('the inertia fortress answers with inertia pages', function () {
    $this->get('/admin/login', ['X-Inertia' => 'true'])
        ->assertOk()
        ->assertJsonPath('component', 'Guardian/Login')
        ->assertJsonPath('props.endpoints.submit', url('/admin/login'))
        ->assertJsonPath('props.registerUrl', null);
});

test('the inertia fortress logs users in', function () {
    $user = $this->createUser(['email' => 'admin@example.com']);

    $this->post('/admin/login', ['identifier' => 'admin@example.com', 'password' => 'password'], ['X-Inertia' => 'true'])
        ->assertRedirect(url('/admin'));

    $this->assertAuthenticatedAs($user);
});
