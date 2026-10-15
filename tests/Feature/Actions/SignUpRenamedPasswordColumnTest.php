<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\SignUp;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\RenamedPasswordUser;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SignUpRenamedPasswordColumnTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('auth.providers.users.model', RenamedPasswordUser::class);
    }

    protected function fortresses(): array
    {
        return [Fortress::make()->product()->default()];
    }

    public function test_the_password_goes_to_the_column_the_model_names(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('secret_hash')->nullable();
        });

        app(SignUp::class)([
            'name' => 'Jane',
            'login' => 'jane@example.com',
            'password' => 'Secret-password-123',
            'password_confirmation' => 'Secret-password-123',
        ]);

        $this->assertTrue(Hash::check('Secret-password-123', RenamedPasswordUser::firstWhere('email', 'jane@example.com')->secret_hash));
    }
}
