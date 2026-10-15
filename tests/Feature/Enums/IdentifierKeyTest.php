<?php

namespace Datalogix\Guardian\Tests\Feature\Enums;

use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Validator;

class IdentifierKeyTest extends TestCase
{
    public function test_email_rules(): void
    {
        $validator = Validator::make(['login' => 'not-an-email'], ['login' => IdentifierKey::Email->rules()]);

        $this->assertTrue($validator->fails());

        $validator = Validator::make(['login' => 'user@example.com'], ['login' => IdentifierKey::Email->rules()]);

        $this->assertFalse($validator->fails());
    }

    public function test_login_rules_enforce_length(): void
    {
        $validator = Validator::make(['login' => 'ab'], ['login' => IdentifierKey::Login->rules()]);
        $this->assertTrue($validator->fails());

        $validator = Validator::make(['login' => 'abcde'], ['login' => IdentifierKey::Login->rules()]);
        $this->assertFalse($validator->fails());
    }

    public function test_username_rules_enforce_alpha_numeric(): void
    {
        $validator = Validator::make(['login' => 'Not_Valid!'], ['login' => IdentifierKey::Username->rules()]);
        $this->assertTrue($validator->fails());

        $validator = Validator::make(['login' => 'validuser1'], ['login' => IdentifierKey::Username->rules()]);
        $this->assertFalse($validator->fails());

        // Capitals are fine: the username is normalized to lower case.
        $validator = Validator::make(['login' => 'ValidUser1'], ['login' => IdentifierKey::Username->rules()]);
        $this->assertFalse($validator->fails());
    }

    public function test_rules_accept_extra_rules(): void
    {
        $rules = IdentifierKey::Email->rules(['confirmed']);

        $this->assertContains('confirmed', $rules);
    }

    public function test_all_cases_have_string_values(): void
    {
        $this->assertSame([
            'email', 'login', 'username',
        ], array_map(fn (IdentifierKey $case) => $case->value, IdentifierKey::cases()));
    }

    public function test_unique_compares_the_value_as_it_is_kept(): void
    {
        $this->createUser(['email' => 'taken@example.com', 'username' => 'taken']);
        $rules = fn (IdentifierKey $key, ?string $column = null) => ['login' => [$key->unique(User::class, $column)]];

        $this->assertTrue(Validator::make(['login' => '  Taken@Example.com '], $rules(IdentifierKey::Email))->fails());
        $this->assertFalse(Validator::make(['login' => 'free@example.com'], $rules(IdentifierKey::Email))->fails());
        $this->assertTrue(Validator::make(['login' => 'TAKEN'], $rules(IdentifierKey::Username))->fails());
        $this->assertTrue(Validator::make(['login' => ' taken '], $rules(IdentifierKey::Login, 'username'))->fails());
        // Left to the "string" rule of rules(), which reports it.
        $this->assertFalse(Validator::make(['login' => ['taken@example.com']], $rules(IdentifierKey::Email))->fails());
    }

    public function test_unique_fails_with_the_message_of_the_unique_rule(): void
    {
        $this->createUser(['email' => 'taken@example.com']);

        $validator = Validator::make(['login' => 'taken@example.com'], ['login' => [IdentifierKey::Email->unique(User::class)]]);

        $this->assertSame([__('validation.unique', ['attribute' => 'login'])], $validator->errors()->get('login'));
    }

    public function test_only_an_e_mail_cannot_be_made_up(): void
    {
        $this->assertFalse(IdentifierKey::Email->canBeGenerated());
        $this->assertTrue(IdentifierKey::Login->canBeGenerated());
        $this->assertTrue(IdentifierKey::Username->canBeGenerated());
    }

    public function test_the_field_tells_the_pages_how_to_show_it_translated(): void
    {
        app()->setLocale('pt_BR');

        $field = IdentifierKey::Email->field();

        $this->assertSame('email', $field['type']);
        $this->assertSame('email', $field['inputmode']);
        $this->assertSame('email@example.com', $field['placeholder']);
        $this->assertNull($field['mask']);
        $this->assertSame(__("Enter your email address and we'll send you a password reset link."), $field['forgotPasswordDescription']);
        $this->assertNotSame("Enter your email address and we'll send you a password reset link.", $field['forgotPasswordDescription']);
        $this->assertSame('text', IdentifierKey::Username->field()['type']);
    }
}
