<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Actions\ChangePassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic(),
        Fortress::make()->admin()->newPasswordRules('length', fn (): array => ['min:20']),
    ]);
});

test('the rules of every fortress of the user count', function () {
    $user = $this->createUser(['password' => Hash::make('old-password')]);

    try {
        app(ChangePassword::class)($user, 'A-new-password-1');
        $this->fail('A password the admin fortress refuses was saved.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['password' => [__('validation.min.string', ['attribute' => 'password', 'min' => 20])]]);
    }

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();

    app(ChangePassword::class)($user, 'A-much-longer-password-1');

    expect(Hash::check('A-much-longer-password-1', $user->fresh()->password))->toBeTrue();
});
