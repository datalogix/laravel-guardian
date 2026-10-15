<?php

namespace Datalogix\Guardian\Tests\Feature\Auth;

use Datalogix\Guardian\Events\ForgettingUserData;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\BareGuard;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Event;

class ForgetUserTest extends TestCase
{
    /**
     * @var array<int, array{0: mixed, 1: bool}> The key of each user the plugins were told to forget, and its `secretsOnly`.
     */
    protected array $forgotten = [];

    protected function fortresses(): array
    {
        return [Fortress::make()->basic()];
    }

    protected function withAFortressWithoutAProvider(): array
    {
        return [Fortress::make()->basic(), Fortress::make()->basic('bare')->path('bare')->guard('bare')];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['auth']->extend('bare', fn () => new BareGuard);
        $app['config']->set('auth.guards.bare', ['driver' => 'bare']);

        parent::getEnvironmentSetUp($app);

        if ($this->name() === 'test_the_config_turns_it_off') {
            $app['config']->set('guardian.forget_deleted_users', false);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        Event::listen(ForgettingUserData::class, fn (ForgettingUserData $event) => $this->forgotten[] = [$event->user->getKey(), $event->secretsOnly]);
    }

    public function test_forget_user_tells_the_plugins_to_forget_the_user_only(): void
    {
        $user = $this->createUser();
        $this->createUser();

        Guardian::forgetUser($user);

        $this->assertSame([[$user->getKey(), false]], $this->forgotten);
    }

    public function test_deleting_the_user_forgets_it(): void
    {
        $user = $this->createUser();

        $user->delete();

        $this->assertSame([[$user->getKey(), false]], $this->forgotten);
    }

    public function test_the_config_turns_it_off(): void
    {
        $user = $this->createUser();

        $user->delete();

        $this->assertSame([], $this->forgotten);
    }

    #[WithFortresses('withAFortressWithoutAProvider')]
    public function test_a_fortress_without_a_user_model_does_not_keep_the_others_from_forgetting(): void
    {
        $user = $this->createUser();

        $user->delete();

        $this->assertSame([[$user->getKey(), false]], $this->forgotten);
    }
}
