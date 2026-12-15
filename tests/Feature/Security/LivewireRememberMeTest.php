<?php

namespace Datalogix\Guardian\Tests\Feature\Security;

use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;

pest()->group('livewire');

test('the remember cookie is not set unless asked to', function () {
    $user = $this->createUser();

    Livewire::test(Login::class)->set('identifier', $user->email)->set('password', 'password')->call('submit');

    $this->assertAuthenticatedAs($user);
    expect(Cookie::hasQueued($this->app['auth']->guard()->getRecallerName()))->toBeFalse();
});

test('asking to be remembered sets the remember cookie', function () {
    $user = $this->createUser();
    $recaller = $this->app['auth']->guard()->getRecallerName();

    Livewire::test(Login::class)->set('identifier', $user->email)->set('password', 'password')->set('remember', true)->call('submit');

    $this->assertAuthenticatedAs($user);
    expect(Cookie::hasQueued($recaller))->toBeTrue();
    expect(Cookie::queued($recaller)->getValue())->toStartWith($user->id.'|'.$user->fresh()->remember_token.'|');
});
