<?php

namespace Datalogix\Guardian\Tests\Feature\Actions\Concerns;

use Closure;
use Datalogix\Guardian\Actions\Concerns\MarksEmailVerified;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Testing\Fixtures\UserWithoutEmailVerification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

function markEmailVerifiedOf(Model $user): void
{
    (new class
    {
        use MarksEmailVerified;

        public function __invoke(Model $user): void
        {
            $this->markEmailVerified($user);
        }
    })($user);
}

test('an address verified before keeps its time', function () {
    $this->freezeTime();
    $user = UserWithoutEmailVerification::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret'), 'email_verified_at' => now()->subYear()]);

    markEmailVerifiedOf($user);

    expect(Date::parse($user->fresh()->email_verified_at)->toDateTimeString())->toBe(now()->subYear()->toDateTimeString());
});

test('a model without the column is left alone', function () {
    Event::fake([Verified::class]);
    Schema::create('plain_users', fn ($table) => $table->id());
    $user = new class extends Model
    {
        protected $table = 'plain_users';

        public $timestamps = false;
    };
    $user->save();

    markEmailVerifiedOf($user);

    Event::assertNotDispatched(Verified::class);
});

test('marking the email verified dispatches verified once', function (Closure $makeUser) {
    Event::fake([Verified::class]);
    $user = $makeUser();

    markEmailVerifiedOf($user);
    markEmailVerifiedOf($user->fresh());

    expect($user->fresh()->email_verified_at)->not->toBeNull();
    Event::assertDispatchedTimes(Verified::class, 1);
})->with([
    'with must verify email' => [fn (): User => test()->createUser(['email_verified_at' => null])],
    'without must verify email' => [fn () => UserWithoutEmailVerification::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret')])],
]);
