<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Actions\UpdatePassword;
use Datalogix\Guardian\Events\SignedIn;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\NewPasswordRules;
use Datalogix\Guardian\Support\PostAuthenticationFlow;
use Datalogix\Guardian\Tests\Fixtures\Plugins\RecordingPlugin;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Plugins\RecordingPrunable;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PluginInfrastructureTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()
                ->plugin(RecordingPlugin::make())
                ->migration($this->usedMigration(), fn (Fortress $fortress) => $fortress->getId() === 'default')
                ->migration($this->unusedMigration(), fn () => false)
                ->prunable('plans', RecordingPrunable::class, fn () => false),
            Fortress::make()->admin(),
        ];
    }

    protected function tearDown(): void
    {
        RecordingPrunable::$runs = [];

        parent::tearDown();
    }

    protected function usedMigration(): string
    {
        return __DIR__.'/../Fixtures/migrations/2026_01_01_100000_create_plans_table.php';
    }

    protected function unusedMigration(): string
    {
        return __DIR__.'/../Fixtures/migrations/2026_01_01_100001_create_unused_table.php';
    }

    public function test_the_migrations_of_the_features_in_use_are_loaded(): void
    {
        $paths = app('migrator')->paths();

        $this->assertContains($this->usedMigration(), $paths);
        $this->assertNotContains($this->unusedMigration(), $paths);
    }

    public function test_a_prunable_is_run_with_every_fortress_and_its_days(): void
    {
        $this->artisan('guardian:prune', ['--days' => ['plans=7']])
            ->expectsOutput('Pruned 3 plan(s).')
            ->assertSuccessful();

        $this->assertSame([[['default', 'admin'], 7]], RecordingPrunable::$runs);
    }

    public function test_a_prunable_counts_for_the_schedule_only_while_it_is_needed(): void
    {
        $fortress = Fortress::make()->id('app');

        $this->assertFalse($fortress->hasAnythingToPrune());

        $fortress->prunable('plans', new RecordingPrunable);

        $this->assertTrue($fortress->hasAnythingToPrune());
    }

    public function test_about_lists_the_plugins_of_each_fortress(): void
    {
        Artisan::call('about', ['--only' => 'guardian', '--json' => true]);
        $about = json_decode(Artisan::output(), true)['guardian'];

        $this->assertSame('recording', $about['fortress_default_plugins']);
        $this->assertArrayNotHasKey('fortress_admin_plugins', $about);
    }

    public function test_without_the_login_page_users_sign_in_on_the_first_fallback_page(): void
    {
        $fortress = Fortress::make()->id('app')
            ->fallbackSignInUrl('sso', fn () => null)
            ->fallbackSignInUrl('passkey', fn (Fortress $fortress) => "https://{$fortress->getId()}.test/passkey");

        $this->assertSame('https://app.test/passkey', $fortress->signInUrl());
        $this->assertNull(Fortress::make()->id('app')->signInUrl());
    }

    public function test_signing_in_is_announced_to_every_plugin(): void
    {
        Event::fake([SignedIn::class]);
        $user = $this->createUser();

        app(PostAuthenticationFlow::class)->handle($user, false, 'passkey', details: ['passkey' => 'Laptop']);

        Event::assertDispatched(SignedIn::class, fn (SignedIn $event) => $event->fortress->getId() === 'default'
            && $event->signIn->user->is($user)
            && $event->signIn->method === 'passkey'
            && $event->signIn->details === ['passkey' => 'Laptop']);
    }

    public function test_a_plugin_adds_rules_to_new_passwords(): void
    {
        Guardian::getDefaultFortress()->newPasswordRules(fn (Fortress $fortress) => ['not_in:Plan-password-1']);

        $this->assertContains('not_in:Plan-password-1', NewPasswordRules::get()['password']);
    }

    public function test_a_plugin_refuses_a_new_password_or_saves_columns_with_it(): void
    {
        $user = $this->createUser(['password' => Hash::make('secret123')]);
        $reasons = [];
        Guardian::getDefaultFortress()->savingPassword(function (Model $user, string $password, string $reason) use (&$reasons) {
            $reasons[] = $reason;

            if ($password === 'Refused-password-1') {
                throw ValidationException::withMessages(['password' => 'Refused.']);
            }

            return ['name' => 'Renamed'];
        });
        $this->actingAs($user);

        try {
            app(UpdatePassword::class)(['current_password' => 'secret123', 'password' => 'Refused-password-1', 'password_confirmation' => 'Refused-password-1']);
            $this->fail('The password was not refused.');
        } catch (ValidationException) {
        }

        $this->assertTrue(Hash::check('secret123', $user->fresh()->password));

        app(UpdatePassword::class)(['current_password' => 'secret123', 'password' => 'Chosen-password-1', 'password_confirmation' => 'Chosen-password-1']);

        $this->assertSame('Renamed', $user->fresh()->name);
        $this->assertSame(['change', 'change'], $reasons);
    }

    public function test_a_plugin_hears_of_a_password_verified_on_signing_in(): void
    {
        $user = $this->createUser(['password' => Hash::make('secret123')]);
        $verified = null;
        Guardian::getDefaultFortress()->passwordVerified(function (Model $user, string $password) use (&$verified) {
            $verified = [$user->getKey(), $password];
        });

        app(Login::class)(['login' => $user->email, 'password' => 'secret123']);

        $this->assertSame([$user->getKey(), 'secret123'], $verified);
    }
}
