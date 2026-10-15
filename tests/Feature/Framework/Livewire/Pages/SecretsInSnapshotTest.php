<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Closure;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\Pages\ConfirmPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\SignUp;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Livewire sends public properties back to the browser: a secret must not outlive the action.
 */
#[Group('livewire')]
class SecretsInSnapshotTest extends TestCase
{
    protected const SECRET = 'MySecretPassw0rd!';

    protected function fortresses(): array
    {
        // With terms, so a sign-up without accepting them fails.
        return [Fortress::make()->product()->default()->signUp(termsUrl: 'https://example.com/terms')];
    }

    public static function failedAttempts(): array
    {
        return [
            'signing in' => [Login::class, fn () => null, [
                'login' => 'someone@example.com',
                'password' => self::SECRET,
            ], 'submit'],
            'signing up' => [SignUp::class, fn () => null, [
                'name' => 'New User',
                'login' => 'new@example.com',
                'password' => self::SECRET,
                'password_confirmation' => self::SECRET,
                'terms' => false,
            ], 'submit'],
            'resetting the password' => [ResetPassword::class, fn () => null, [
                'password' => self::SECRET,
                'password_confirmation' => self::SECRET,
            ], 'submit', ['token' => 'not-a-valid-token', 'login' => 'someone@example.com']],
            'confirming the password' => [ConfirmPassword::class, function (self $test) {
                $test->actingAs($test->createUser());
            }, ['password' => self::SECRET], 'submit'],
        ];
    }

    #[DataProvider('failedAttempts')]
    public function test_a_failed_attempt_does_not_send_the_secret_back_to_the_browser(string $page, Closure $arrange, array $fields, string $action, array $mount = []): void
    {
        $arrange($this);

        $component = Livewire::test($page, $mount);

        foreach ($fields as $field => $value) {
            $component->set($field, $value);
        }

        $component->call($action)->assertHasErrors();

        $this->assertStringNotContainsString(self::SECRET, json_encode($component->snapshot));
    }
}
