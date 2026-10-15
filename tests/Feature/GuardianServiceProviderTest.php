<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\Controllers\LoginController as InertiaLoginController;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\GuardianManager;
use Datalogix\Guardian\GuardianServiceProvider;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Plugins\RecordingPrunable;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\Group;

class GuardianServiceProviderTest extends TestCase
{
    public function test_guardian_is_bound_to_the_guardian_manager(): void
    {
        $this->assertInstanceOf(GuardianManager::class, $this->app->make('guardian'));
        $this->assertSame($this->app->make('guardian'), $this->app->make(GuardianManager::class));
    }

    public function test_guardian_manager_is_scoped(): void
    {
        $this->assertSame($this->app->make('guardian'), $this->app->make('guardian'));
    }

    public function test_fortress_registry_is_a_singleton(): void
    {
        $this->assertSame(
            $this->app->make(FortressRegistry::class),
            $this->app->make(FortressRegistry::class),
        );
    }

    #[Group('livewire')]
    #[Group('inertia')]
    public function test_framework_resolver_has_livewire_and_inertia_registered(): void
    {
        $resolver = $this->app->make(FrameworkResolver::class);

        $this->assertSame(
            Login::class,
            $resolver->resolveComponent('login', Framework::Livewire)
        );

        $this->assertSame(
            InertiaLoginController::class,
            $resolver->resolveComponent('login', Framework::Inertia)
        );
    }

    public function test_config_is_published(): void
    {
        $paths = ServiceProvider::pathsToPublish(GuardianServiceProvider::class, 'guardian-config');

        $this->assertNotEmpty($paths);
        $this->assertStringEndsWith('config/guardian.php', array_key_first($paths));
    }

    public function test_lang_is_published(): void
    {
        $paths = ServiceProvider::pathsToPublish(GuardianServiceProvider::class, 'guardian-lang');

        $this->assertNotEmpty($paths);
    }

    public function test_package_views_are_loaded(): void
    {
        $this->assertTrue(view()->exists('guardian::login'));
    }

    public function test_console_commands_are_registered(): void
    {
        $this->assertArrayHasKey('guardian:cache-components', $this->app['Illuminate\Contracts\Console\Kernel']->all());
        $this->assertArrayHasKey('guardian:clear-cached-components', $this->app['Illuminate\Contracts\Console\Kernel']->all());
        $this->assertArrayHasKey('guardian:prune', $this->app['Illuminate\Contracts\Console\Kernel']->all());
    }

    public function test_login_route_is_registered_after_boot(): void
    {
        $this->assertTrue(Route::has('auth.login'));
    }

    protected function withPrunable(): array
    {
        return [Fortress::make()->basic()->prunable('plans', RecordingPrunable::class)];
    }

    #[WithFortresses('withPrunable')]
    public function test_booting_leaves_the_schedule_unmade_until_it_is_needed(): void
    {
        $this->assertFalse($this->app->resolved(Schedule::class));

        $events = collect($this->app->make(Schedule::class)->events())->map(fn ($event) => $event->command ?? '')->implode('|');

        $this->assertStringContainsString('guardian:prune', $events);
    }

    public function test_pruning_is_not_scheduled_without_anything_to_prune(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())->map(fn ($event) => $event->command ?? '')->implode('|');

        $this->assertStringNotContainsString('guardian:prune', $events);
    }

    protected function nicknameMigration(): string
    {
        return dirname(__DIR__).'/Fixtures/migrations/2026_01_01_100001_add_nickname_column_to_users_table.php';
    }

    protected function withNicknameUsed(): array
    {
        return [Fortress::make()->basic()->migration($this->nicknameMigration(), fn () => true)];
    }

    #[WithFortresses('withNicknameUsed')]
    public function test_a_user_column_migration_is_loaded_while_a_fortress_uses_it(): void
    {
        $paths = implode('|', $this->app->make('migrator')->paths());

        $this->assertStringContainsString('add_nickname_column_to_users_table', $paths);
    }

    protected function withNicknameUnused(): array
    {
        return [Fortress::make()->basic()->migration($this->nicknameMigration(), fn () => false)];
    }

    #[WithFortresses('withNicknameUnused')]
    public function test_a_user_column_migration_is_not_loaded_while_no_fortress_uses_it(): void
    {
        $paths = implode('|', $this->app->make('migrator')->paths());

        $this->assertStringNotContainsString('add_nickname_column_to_users_table', $paths);
    }
}
