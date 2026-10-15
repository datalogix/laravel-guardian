<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Concerns\HasModelColumns;
use Datalogix\GuardianPluginKit\Testing\Fixtures\UserWithoutEmailVerification;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class MarkEmailVerifiedTest extends TestCase
{
    protected function marking(Model $user): void
    {
        (new class
        {
            use HasModelColumns;

            public function __invoke(Model $user): void
            {
                $this->markEmailVerified($user);
            }
        })($user);
    }

    public function test_a_model_without_must_verify_email_gets_its_column_filled(): void
    {
        $user = UserWithoutEmailVerification::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret')]);

        $this->marking($user);

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_a_model_with_must_verify_email_is_marked_verified(): void
    {
        $user = $this->createUser(['email_verified_at' => null]);

        $this->marking($user);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_address_verified_before_keeps_its_time(): void
    {
        $user = UserWithoutEmailVerification::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret'), 'email_verified_at' => now()->subYear()]);

        $this->marking($user);

        $this->assertTrue(Carbon::parse($user->fresh()->email_verified_at)->lt(now()->subMonths(11)));
    }
}
