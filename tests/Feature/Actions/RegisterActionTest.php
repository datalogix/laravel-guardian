<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Actions\SendVerificationEmail;
use Datalogix\Guardian\Exceptions\EmailVerificationException;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlowResult;
use Datalogix\Guardian\Testing\Fixtures\SoftDeletingUser;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;
use Datalogix\Guardian\Tests\Fixtures\Users\PlainPasswordUser;
use Datalogix\Guardian\Tests\Fixtures\Users\RenamedPasswordUser;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('the password is hashed exactly once', function () {
    app(Register::class)($this->registerPayload());

    $stored = User::whereEmail('new@example.com')->firstOrFail()->password;

    expect(Hash::isHashed($stored))->toBeTrue();
    expect(Hash::check('Password123!', $stored))->toBeTrue();
});

test('a model without the hashed cast never gets the password in plain text', function () {
    config(['auth.providers.users.model' => PlainPasswordUser::class]);
    Auth::forgetGuards();
    expect((new PlainPasswordUser(['password' => 'typed']))->getAttributes()['password'])->toBe('typed');

    app(Register::class)($this->registerPayload());

    $stored = DB::table('users')->where('email', 'new@example.com')->value('password');
    expect(Hash::isHashed($stored))->toBeTrue();
    expect(Hash::check('Password123!', $stored))->toBeTrue();
});

test('the password goes to the column the model names', function () {
    Schema::table('users', function (Blueprint $table): void {
        $table->string('password')->nullable()->change();
        $table->string('secret_hash')->nullable();
    });
    config(['auth.providers.users.model' => RenamedPasswordUser::class]);
    Auth::forgetGuards();

    app(Register::class)($this->registerPayload());

    expect(Hash::check('Password123!', RenamedPasswordUser::firstWhere('email', 'new@example.com')->secret_hash))->toBeTrue();
});

it('creates a user and authenticates', function () {
    $result = app(Register::class)($this->registerPayload());

    expect($result)->toEqual(PostAuthenticationFlowResult::authenticated());
    $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    expect(Guardian::isAuthenticated())->toBeTrue();
});

it('fires the registered event', function () {
    Event::fake([Registered::class]);

    app(Register::class)($this->registerPayload());

    Event::assertDispatched(Registered::class, fn (Registered $event): bool => $event->user->email === 'new@example.com');
});

test('the verification email is sent once by the listener of laravel', function () {
    Notification::fake();

    app(Register::class)($this->registerPayload());

    Notification::assertSentToTimes(User::whereEmail('new@example.com')->firstOrFail(), VerifyEmail::class, 1);
});

test('guardian sends the verification email when the application does not listen for it', function () {
    // An application that removed the listener Laravel registers out of the box.
    Event::forget(Registered::class);
    Notification::fake();

    app(Register::class)($this->registerPayload());

    Notification::assertSentToTimes(User::whereEmail('new@example.com')->firstOrFail(), VerifyEmail::class, 1);
});

test('fields outside the form do not reach the model', function () {
    // The fixture model has $guarded = [], so it would take any of them.
    app(Register::class)($this->registerPayload([
        'email_verified_at' => now(),
        'can_access' => false,
    ]));

    $user = User::whereEmail('new@example.com')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    expect($user->can_access)->toBeTrue();
});

test('an application adds fields by extending the rules', function () {
    $register = new class(app(PostAuthenticationFlow::class)) extends Register
    {
        public static function rules(): array
        {
            return [...parent::rules(), 'username' => ['required', 'string']];
        }
    };

    $register($this->registerPayload(['username' => 'newbie']));

    expect(User::whereEmail('new@example.com')->firstOrFail()->username)->toBe('newbie');
});

test('the email of a soft deleted account is refused', function () {
    Schema::table('users', fn ($table) => $table->softDeletes());
    config(['auth.providers.users.model' => SoftDeletingUser::class]);
    Auth::forgetGuards();
    SoftDeletingUser::create(['name' => 'Old', 'email' => 'taken@example.com', 'password' => 'x'])->delete();

    try {
        app(Register::class)($this->registerPayload(['identifier' => 'taken@example.com']));
        $this->fail('The registration went through.');
    } catch (RegistrationException $exception) {
        expect($exception->errors())->toBe(RegistrationException::alreadyTaken('identifier', __('Email'))->errors());
    }
});

test('trying taken addresses counts against the limit', function () {
    $this->createUser(['email' => 'taken@example.com']);

    for ($i = 0; $i < Guardian::getRegisterFeature()->getMaxAttempts(); $i++) {
        try {
            app(Register::class)($this->registerPayload(['identifier' => 'taken@example.com']));
        } catch (RegistrationException) {
        }
    }

    $this->expectRateLimited(RegistrationException::class);

    app(Register::class)($this->registerPayload(['identifier' => 'taken@example.com']));
});

test('one address cannot try identifier after identifier', function () {
    $maxAttempts = Guardian::getRegisterFeature()->getMaxAttempts();

    for ($i = 0; $i < $maxAttempts * Register::IP_ATTEMPTS_MULTIPLIER; $i++) {
        $this->createUser(['email' => "taken{$i}@example.com"]);

        try {
            app(Register::class)($this->registerPayload(['identifier' => "taken{$i}@example.com"]));
        } catch (RegistrationException) {
        }
    }

    $this->expectRateLimited(RegistrationException::class);

    app(Register::class)($this->registerPayload(['identifier' => 'one-more@example.com']));
});

test('without fields none are asked for', function () {
    expect(preg_grep('/^fields\./', array_keys(Register::rules())))->toBe([]);
});

test('registering does not fail when the verification e-mail is throttled', function () {
    // Without Laravel's own listener, Guardian sends the e-mail itself.
    Event::forget(Registered::class);
    $this->app->bind(SendVerificationEmail::class, fn (): SendVerificationEmail => new class extends SendVerificationEmail
    {
        public function __invoke(Model $user): bool
        {
            throw EmailVerificationException::rateLimited(60);
        }
    });

    app(Register::class)($this->registerPayload(['identifier' => 'throttled@example.com']));

    $this->assertDatabaseHas('users', ['email' => 'throttled@example.com']);
});
