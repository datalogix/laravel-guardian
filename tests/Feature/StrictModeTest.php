<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Actions\ResetPassword;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\UserAttributes;
use Datalogix\GuardianPluginKit\Events\CollectingUserData;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

/**
 * Applications often run with `Model::shouldBeStrict()`: Guardian must not read the columns a table may lack,
 * like those of a feature another fortress has, or a name when users sign in with a CPF.
 */
class StrictModeTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->default()];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        User::query()->insert(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret123'), 'can_access' => true]);

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('name'));

        Model::preventAccessingMissingAttributes();
    }

    protected function tearDown(): void
    {
        Model::preventAccessingMissingAttributes(false);

        parent::tearDown();
    }

    public function test_signing_in(): void
    {
        app(Login::class)(['login' => 'jane@example.com', 'password' => 'secret123']);

        $this->assertAuthenticated();
    }

    public function test_resetting_the_password(): void
    {
        app(ResetPassword::class)([
            'token' => Password::broker()->createToken(User::firstWhere('email', 'jane@example.com')),
            'email' => 'jane@example.com',
            'password' => 'Chosen-password-1',
            'password_confirmation' => 'Chosen-password-1',
        ]);

        $this->assertTrue(Hash::check('Chosen-password-1', User::firstWhere('email', 'jane@example.com')->password));
    }

    public function test_collecting_the_data_of_the_user(): void
    {
        $user = User::firstWhere('email', 'jane@example.com');

        event($collecting = new CollectingUserData(Guardian::getCurrentOrDefaultFortress(), $user));

        $this->assertSame([], $collecting->sections);
        $this->assertSame('jane@example.com', UserAttributes::get($user, 'email'));
        $this->assertNull(UserAttributes::get($user, 'name'));
    }
}
