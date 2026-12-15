<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Actions\ChangePassword;
use Datalogix\Guardian\Tests\Concerns\ResetsPasswordThroughTheAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(ResetsPasswordThroughTheAction::class);

defineEnvironment(function () {
    // The transaction levels the rule of the admin fortress ran in.
    $this->levels = [];

    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->newPasswordRules('level', function (): array {
            $this->levels[] = DB::transactionLevel();

            return ['min:8'];
        }),
    ]);
});

test('the rules of the other fortresses run before the transaction opens', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);
    $level = DB::transactionLevel();

    app(ChangePassword::class)($user, 'A-new-password-1');
    $this->resetTo($user->email, Password::broker()->createToken($user), 'Another-password-1');

    expect($this->levels)->toBe([$level, $level]);
    expect(Hash::check('Another-password-1', $user->fresh()->password))->toBeTrue();
});
