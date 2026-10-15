<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Actions\SendEmailVerificationNotification;
use Datalogix\Guardian\Actions\SignUp;
use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Exceptions\EmailVerificationThrottledException;
use Datalogix\Guardian\Exceptions\SignUpException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\AuthenticationFlowResult;
use Datalogix\Guardian\Support\PostAuthenticationFlow;
use Datalogix\Guardian\Tests\Fixtures\DenyingUser;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class SignUpActionTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->product()->default()];
    }

    protected function withUsersWhoCannotSignIn(): array
    {
        config([
            'auth.providers.denied_users' => ['driver' => 'eloquent', 'model' => DenyingUser::class],
            'auth.guards.denied' => ['driver' => 'session', 'provider' => 'denied_users'],
        ]);

        return [Fortress::make()->product()->default()->guard('denied')];
    }

    protected function validData(array $overrides = []): array
    {
        return [
            'name' => 'New User',
            'login' => 'new@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => true,
            ...$overrides,
        ];
    }

    public function test_the_password_is_hashed_exactly_once(): void
    {
        app(SignUp::class)($this->validData());

        $stored = User::whereEmail('new@example.com')->firstOrFail()->password;

        $this->assertTrue(Hash::isHashed($stored));
        $this->assertTrue(Hash::check('Password123!', $stored));
    }

    public function test_it_creates_a_user_and_authenticates(): void
    {
        $result = app(SignUp::class)($this->validData());

        $this->assertEquals(AuthenticationFlowResult::authenticated(), $result);
        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
        $this->assertTrue(Guardian::isAuthenticated());
    }

    public function test_it_fires_the_registered_event(): void
    {
        Event::fake([Registered::class]);

        app(SignUp::class)($this->validData());

        Event::assertDispatched(Registered::class);
    }

    public function test_the_verification_email_is_sent_once_by_the_listener_of_laravel(): void
    {
        Notification::fake();

        app(SignUp::class)($this->validData());

        Notification::assertSentToTimes(User::whereEmail('new@example.com')->firstOrFail(), VerifyEmail::class, 1);
    }

    public function test_guardian_sends_the_verification_email_when_the_application_does_not_listen_for_it(): void
    {
        // An application that removed the listener Laravel registers out of the box.
        Event::forget(Registered::class);
        Notification::fake();

        app(SignUp::class)($this->validData());

        Notification::assertSentToTimes(User::whereEmail('new@example.com')->firstOrFail(), VerifyEmail::class, 1);
    }

    #[WithFortresses('withUsersWhoCannotSignIn')]
    public function test_it_rejects_users_who_cannot_access_the_fortress(): void
    {
        $this->expectException(SignUpException::class);
        $this->expectExceptionMessage(SignUpException::cannotAccess()->getMessage());

        app(SignUp::class)($this->validData());
    }

    public function test_fields_outside_the_form_do_not_reach_the_model(): void
    {
        // The fixture model has $guarded = [], so it would take any of them.
        app(SignUp::class)($this->validData([
            'email_verified_at' => now(),
            'can_access' => false,
        ]));

        $user = User::whereEmail('new@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->can_access);
    }

    public function test_an_application_adds_fields_by_extending_the_rules(): void
    {
        $signUp = new class(app(PostAuthenticationFlow::class)) extends SignUp
        {
            public static function rules(): array
            {
                return [...parent::rules(), 'username' => ['required', 'string']];
            }
        };

        $signUp($this->validData(['username' => 'newbie']));

        $this->assertSame('newbie', User::whereEmail('new@example.com')->firstOrFail()->username);
    }

    public function test_it_is_rate_limited(): void
    {
        $maxAttempts = Guardian::getSignUpFeature()->getMaxAttempts();

        // The same login every time: the attempts share one throttle key.
        for ($i = 0; $i < $maxAttempts; $i++) {
            try {
                app(SignUp::class)($this->validData());
            } catch (\Throwable) {
                // Only the throttle counter matters here.
            }
        }

        $this->expectException(SignUpException::class);

        try {
            app(SignUp::class)($this->validData());
        } catch (SignUpException $exception) {
            $this->assertStringContainsString('seconds', $exception->errors()['login'][0]);

            throw $exception;
        }
    }

    protected function withTerms(): array
    {
        return [Fortress::make()->product()->default()->signUp(termsUrl: 'https://example.com/terms')];
    }

    #[WithFortresses('withTerms')]
    public function test_rules_require_terms_acceptance(): void
    {
        $validator = Validator::make($this->validData(['terms' => false]), SignUp::rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('terms', $validator->errors()->toArray());
    }

    public function test_a_taken_email_is_refused(): void
    {
        $this->createUser(['email' => 'taken@example.com']);

        try {
            app(SignUp::class)($this->validData(['login' => 'Taken@Example.com']));
            $this->fail('The sign-up went through.');
        } catch (SignUpException $exception) {
            $this->assertSame([__('validation.unique', ['attribute' => __('Email')])], $exception->errors()['login']);
        }
    }

    #[WithFortresses('identifiedByUsername')]
    public function test_the_field_that_is_taken_is_the_one_told(): void
    {
        $this->createUser(['email' => 'first@example.com', 'username' => 'taken1']);

        try {
            app(SignUp::class)($this->validData(['login' => 'taken1', 'email' => 'second@example.com']));
            $this->fail('The sign-up went through.');
        } catch (SignUpException $exception) {
            $this->assertSame([__('validation.unique', ['attribute' => __('Username')])], $exception->errors()['login']);
        }

        try {
            app(SignUp::class)($this->validData(['login' => 'free123', 'email' => 'first@example.com']));
            $this->fail('The sign-up went through.');
        } catch (SignUpException $exception) {
            $this->assertSame([__('validation.unique', ['attribute' => __('Email')])], $exception->errors()['email']);
        }
    }

    #[WithFortresses('identifiedByUsername')]
    public function test_a_login_taken_meanwhile_is_told_as_such(): void
    {
        $this->createUser(['email' => 'other@example.com', 'username' => 'racer1']);

        // Taken after the check: only the unique index of the column sees it.
        $signUp = new class(app(PostAuthenticationFlow::class)) extends SignUp
        {
            protected bool $checked = false;

            protected function takenField(string $modelClass, array $attributes): ?string
            {
                if (! $this->checked) {
                    $this->checked = true;

                    return null;
                }

                return parent::takenField($modelClass, $attributes);
            }
        };

        try {
            $signUp($this->validData(['login' => 'racer1', 'email' => 'racer@example.com']));
            $this->fail('The sign-up went through.');
        } catch (SignUpException $exception) {
            $this->assertSame([__('validation.unique', ['attribute' => __('Username')])], $exception->errors()['login']);
        }
    }

    public function test_trying_taken_addresses_counts_against_the_limit(): void
    {
        $this->createUser(['email' => 'taken@example.com']);

        for ($i = 0; $i < Guardian::getSignUpFeature()->getMaxAttempts(); $i++) {
            try {
                app(SignUp::class)($this->validData(['login' => 'taken@example.com']));
            } catch (SignUpException) {
                // Taken.
            }
        }

        $this->expectRateLimitedBy(SignUpException::class);

        app(SignUp::class)($this->validData(['login' => 'taken@example.com']));
    }

    public function test_one_address_cannot_try_login_after_login(): void
    {
        $maxAttempts = Guardian::getSignUpFeature()->getMaxAttempts();

        for ($i = 0; $i < $maxAttempts * ForgotPassword::IP_ATTEMPTS_MULTIPLIER; $i++) {
            $this->createUser(['email' => "taken{$i}@example.com"]);

            try {
                app(SignUp::class)($this->validData(['login' => "taken{$i}@example.com"]));
            } catch (SignUpException) {
                // Taken.
            }
        }

        $this->expectRateLimitedBy(SignUpException::class);

        app(SignUp::class)($this->validData(['login' => 'one-more@example.com']));
    }

    public function test_without_terms_to_link_to_none_are_asked_for(): void
    {
        $this->assertArrayNotHasKey('terms', SignUp::rules());
    }

    #[WithFortresses('withTerms')]
    public function test_the_acceptance_of_the_terms_is_kept_by_a_model_with_the_column(): void
    {
        Schema::table('users', fn ($table) => $table->timestamp('terms_accepted_at')->nullable());

        app(SignUp::class)($this->validData(['login' => 'terms@example.com', 'terms' => true]));

        $this->assertNotNull(DB::table('users')->where('email', 'terms@example.com')->value('terms_accepted_at'));
    }

    protected function identifiedByUsername(): array
    {
        return [Fortress::make()->product()->default()->identifierKey(IdentifierKey::Username)];
    }

    #[WithFortresses('identifiedByUsername')]
    public function test_rules_require_a_separate_email_field_when_the_identifier_is_not_email(): void
    {
        $rules = SignUp::rules();

        $this->assertArrayHasKey('email', $rules);
        $this->assertArrayHasKey('login', $rules);
    }

    public function test_signing_up_does_not_fail_when_the_verification_e_mail_is_throttled(): void
    {
        // Without Laravel's own listener, Guardian sends the e-mail itself.
        Event::forget(Registered::class);
        $this->app->bind(SendEmailVerificationNotification::class, fn () => new class extends SendEmailVerificationNotification
        {
            public function __invoke(Model $user): bool
            {
                throw new EmailVerificationThrottledException(60);
            }
        });

        app(SignUp::class)($this->validData(['login' => 'throttled@example.com']));

        $this->assertDatabaseHas('users', ['email' => 'throttled@example.com']);
    }
}
