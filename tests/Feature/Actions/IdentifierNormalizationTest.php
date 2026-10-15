<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Actions\SignUp;
use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Exceptions\SignUpException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;

class IdentifierNormalizationTest extends TestCase
{
    protected function withEmail(): array
    {
        return [Fortress::make()->basic()->signUp()->emailVerification(isRequired: false)];
    }

    public static function normalizedValues(): array
    {
        return [
            'e-mail with capitals and spaces' => [IdentifierKey::Email, ' Foo@Example.COM ', 'foo@example.com'],
            'username with capitals' => [IdentifierKey::Username, 'JohnDoe', 'johndoe'],
            'login with spaces' => [IdentifierKey::Login, ' MyLogin ', 'MyLogin'],
        ];
    }

    #[DataProvider('normalizedValues')]
    public function test_identifiers_are_normalized(IdentifierKey $key, string $typed, string $normalized): void
    {
        $this->assertSame($normalized, $key->normalize($typed));
    }

    protected function signUp(array $data): void
    {
        $data += ['name' => 'Test', 'password' => 'Secret-Pass-123!', 'password_confirmation' => 'Secret-Pass-123!', 'terms' => true];

        app(SignUp::class)(Validator::validate($data, SignUp::rules()));

        Guardian::auth()->logout();
    }

    #[WithFortresses('withEmail')]
    public function test_an_e_mail_is_stored_in_lower_case_and_unique_whatever_its_case(): void
    {
        $this->signUp(['login' => 'Foo@Example.com']);

        $this->assertDatabaseHas('users', ['email' => 'foo@example.com']);

        $this->expectException(SignUpException::class);

        $this->signUp(['login' => 'FOO@example.COM']);
    }

    #[WithFortresses('withEmail')]
    public function test_an_e_mail_signs_in_whatever_its_case(): void
    {
        $this->signUp(['login' => 'foo@example.com']);

        app(Login::class)(['login' => 'FOO@Example.com', 'password' => 'Secret-Pass-123!']);

        $this->assertTrue(Guardian::isAuthenticated());
    }

    #[WithFortresses('withEmail')]
    public function test_a_reset_link_is_sent_whatever_the_case_of_the_e_mail(): void
    {
        Notification::fake();
        $this->signUp(['login' => 'foo@example.com']);

        app(ForgotPassword::class)(['login' => 'FOO@Example.com']);

        Notification::assertSentTo(User::whereEmail('foo@example.com')->firstOrFail(), ResetPassword::class);
    }

    protected function withUsername(): array
    {
        return [Fortress::make()->basic()->signUp()->identifierKey(IdentifierKey::Username)->emailVerification(isRequired: false)];
    }

    #[WithFortresses('withUsername')]
    public function test_a_username_signs_in_whatever_its_case(): void
    {
        $this->signUp(['login' => 'JohnDoe', 'email' => 'john@example.com']);

        $this->assertDatabaseHas('users', ['username' => 'johndoe']);

        $data = Validator::validate(['login' => 'JOHNDOE', 'password' => 'Secret-Pass-123!'], Login::rules());
        app(Login::class)($data);

        $this->assertTrue(Guardian::isAuthenticated());
    }

    public function test_a_value_that_is_not_text_is_left_as_it_is(): void
    {
        $this->assertNull(IdentifierKey::Login->normalize(null));
        $this->assertSame(123, IdentifierKey::Email->normalize(123));
    }
}
