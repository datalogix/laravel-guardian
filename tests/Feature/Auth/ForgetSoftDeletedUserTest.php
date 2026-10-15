<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\Fixtures\SoftDeletingUser;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ForgetSoftDeletedUserTest extends TestCase
{
    /**
     * @var array<int, bool> The `secretsOnly` of each forgetting the plugins were told of.
     */
    protected array $forgotten = [];

    protected function fortresses(): array
    {
        return [Fortress::make()->basic()];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('auth.providers.users.model', SoftDeletingUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::table('users', fn (Blueprint $table) => $table->softDeletes());
        Event::listen(ForgettingUserData::class, fn (ForgettingUserData $event) => $this->forgotten[] = $event->secretsOnly);
    }

    protected function user(): SoftDeletingUser
    {
        return SoftDeletingUser::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret')]);
    }

    public function test_a_soft_deleted_user_loses_its_secrets_only(): void
    {
        $user = $this->user();

        $user->delete();

        $this->assertSame([true], $this->forgotten);
    }

    public function test_a_force_deleted_user_is_forgotten(): void
    {
        $user = $this->user();

        $user->forceDelete();

        $this->assertSame([false], $this->forgotten);
    }

    public function test_a_deletion_rolled_back_forgets_nothing(): void
    {
        $user = $this->user();

        DB::beginTransaction();
        $user->forceDelete();
        DB::rollBack();

        $this->assertSame([], $this->forgotten);
    }
}
