<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\RecordingTimebox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->passwordReset(revealsAccounts: true)]);
});

test('revealing accounts tells apart an existing account an unknown one and a throttled request', function () {
    Notification::fake();

    $user = $this->createUser();
    $action = app(ForgotPassword::class);

    expect($action(['identifier' => $user->email]))->toBe(Password::RESET_LINK_SENT);
    expect($action(['identifier' => $user->email]))->toBe(Password::RESET_THROTTLED);
    expect($action(['identifier' => 'nobody@example.com']))->toBe(Password::INVALID_USER);
});

test('a user who cannot access the fortress is answered like an unknown one and gets no token', function () {
    Notification::fake();

    $user = $this->createUser(['can_access' => false]);

    expect(app(ForgotPassword::class)(['identifier' => $user->email]))->toBe(Password::INVALID_USER);
    expect(DB::table('password_reset_tokens')->count())->toBe(0);
    Notification::assertNothingSent();
});

it('does not wait for the timebox when revealing accounts', function () {
    Notification::fake();
    $timebox = new RecordingTimebox;
    $this->app->instance(Timebox::class, $timebox);

    app(ForgotPassword::class)(['identifier' => 'nobody@example.com']);

    expect($timebox->microseconds)->toBe([]);
});
