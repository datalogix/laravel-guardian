<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Datalogix\Guardian\Tests\Concerns\ResetsPasswordThroughTheAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(ResetsPasswordThroughTheAction::class);

defineEnvironment(function ($app) {
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);

    // The fortresses whose hook ran.
    $this->ran = [];

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->savingPassword('ran', function (): void {
            $this->ran[] = 'default';
        }),
        Fortress::make()->id('other')->savingPassword('ran', function (): array {
            $this->ran[] = 'other';

            return ['name' => 'Saved by other'];
        }),
        Fortress::make()->id('admins')->guard('admin')->savingPassword('ran', function (): void {
            $this->ran[] = 'admins';
        }),
    ]);
});

test('the hooks of every fortress of the user take part', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);

    $this->resetTo($user->email, Password::broker()->createToken($user), 'NewPassword123!');

    expect($this->ran)->toBe(['default', 'other']);
    expect($user->fresh()->name)->toBe('Saved by other');
});

test('the fortresses of the user are looked up once', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $action = new class extends ResetPassword
    {
        public int $lookups = 0;

        protected function fortressesOf(Model $user, Fortress $current): array
        {
            $this->lookups++;

            return parent::fortressesOf($user, $current);
        }
    };

    $action(['token' => Password::broker()->createToken($user), 'identifier' => $user->email, 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!']);

    expect($action->lookups)->toBe(1);
});
