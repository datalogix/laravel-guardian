<?php

namespace Datalogix\Guardian\Tests\Feature;

use Closure;
use Datalogix\Guardian\AbstractPlugin;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\AuthenticationStepConfigurationException;
use Datalogix\Guardian\Exceptions\EmailVerificationConfigurationException;
use Datalogix\Guardian\Exceptions\FeatureConfigurationException;
use Datalogix\Guardian\Exceptions\FortressRegistryConfigurationException;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Exceptions\GuardConfigurationException;
use Datalogix\Guardian\Exceptions\IdentifierConfigurationException;
use Datalogix\Guardian\Exceptions\LoginConfigurationException;
use Datalogix\Guardian\Exceptions\PasswordConfirmationConfigurationException;
use Datalogix\Guardian\Exceptions\PasswordResetConfigurationException;
use Datalogix\Guardian\Exceptions\PluginConfigurationException;
use Datalogix\Guardian\Exceptions\PrunableConfigurationException;
use Datalogix\Guardian\Exceptions\RouteConfigurationException;
use Datalogix\Guardian\Features\LoginFeature;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Datalogix\Guardian\Testing\Fixtures\BareGuard;
use Datalogix\Guardian\Testing\Fixtures\Enums\CpfIdentifier;
use Datalogix\Guardian\Testing\Fixtures\OtherConnectionAdmin;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Testing\Fixtures\UserWithoutEmailVerification;
use Datalogix\Guardian\Tests\Fixtures\Adapters\UninstalledInertiaAdapter;
use Datalogix\Guardian\Tests\Fixtures\Adapters\UninstalledLivewireAdapter;
use Datalogix\Guardian\Tests\Fixtures\Enums\PresetMaskIdentifier;
use Datalogix\Guardian\Tests\Fixtures\Enums\TokenMaskIdentifier;
use Datalogix\Guardian\Tests\Fixtures\Features\SamePageAsLoginFeature;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;
use Datalogix\Guardian\Tests\Fixtures\Steps\OtherTermsStep;
use Datalogix\Guardian\Tests\Fixtures\Users\GhostUser;
use Datalogix\Guardian\Tests\Fixtures\Users\LoginOnlyUser;
use Datalogix\Guardian\Tests\Fixtures\Users\UnreachableUser;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

test('validate throws when no fortress is registered', function () {
    $registry = new FortressRegistry;

    expect(fn () => $registry->validate())
        ->toThrow(FortressRegistryConfigurationException::class, FortressRegistryConfigurationException::noneRegistered()->getMessage());
});

test('validate throws when two fortresses share an instance of a plugin', function () {
    $plugin = PingPlugin::make();
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->plugin($plugin));
    $registry->register(Fortress::make()->admin()->plugin($plugin));

    expect(fn () => $registry->validate())
        ->toThrow(PluginConfigurationException::class, PluginConfigurationException::sharedAcrossFortresses('default', 'admin', 'ping')->getMessage());
});

test('validate throws when no default fortress is set', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('main'));

    expect(fn () => $registry->validate())
        ->toThrow(FortressRegistryConfigurationException::class, FortressRegistryConfigurationException::noDefault()->getMessage());
});

test('validate throws when multiple defaults are set', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('one')->default());
    $registry->register(Fortress::make()->id('two')->default());

    expect(fn () => $registry->validate())
        ->toThrow(FortressRegistryConfigurationException::class, FortressRegistryConfigurationException::multipleDefaults(['one', 'two'])->getMessage());
});

test('validate throws when email verification is required without a prompt route', function () {
    $registry = new FortressRegistry;
    $registry->register(
        Fortress::make()->id('default')->default()
            ->emailVerification(promptRouteAction: false, isRequired: true)
    );

    expect(fn () => $registry->validate())
        ->toThrow(EmailVerificationConfigurationException::class, EmailVerificationConfigurationException::missingPromptPage('default')->getMessage());
});

test('validate throws when a plugin asks for a confirmed password without the page', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->login()->plugin(new class extends AbstractPlugin
    {
        public function getId(): string
        {
            return 'secret-page';
        }

        public function validate(Fortress $fortress): void
        {
            $fortress->ensurePasswordConfirmation('secretPage');
        }
    }));

    expect(fn () => $registry->validate())
        ->toThrow(PasswordConfirmationConfigurationException::class, PasswordConfirmationConfigurationException::missing('default', 'secretPage')->getMessage());
});

test('validate throws when a fortress of another guard asks for the password with laravels middleware', function () {
    config(['auth.guards.admin' => ['driver' => 'session', 'provider' => 'users']]);
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic());
    $registry->register(Fortress::make()->admin()->guard('admin')->passwordConfirmation(middlewareName: 'password.confirm'));

    expect(fn () => $registry->validate(checksSchema: false))
        ->toThrow(PasswordConfirmationConfigurationException::class, PasswordConfirmationConfigurationException::sharedConfirmationOnAnotherGuard('admin', 'admin', 'password.confirm')->getMessage());
});

test('validate passes when the default guard asks for the password with laravels middleware', function () {
    config(['auth.guards.admin' => ['driver' => 'session', 'provider' => 'users']]);
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->passwordConfirmation(middlewareName: 'password.confirm'));
    $registry->register(Fortress::make()->admin()->guard('admin'));

    expect(fn () => $registry->validate(checksSchema: false))->not->toThrow(PasswordConfirmationConfigurationException::class);
});

test('validate passes when a fortress of another guard names laravels middleware without the page', function () {
    config(['auth.guards.admin' => ['driver' => 'session', 'provider' => 'users']]);
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic());
    $registry->register(Fortress::make()->admin()->guard('admin')->passwordConfirmation(routeAction: false, middlewareName: 'password.confirm'));

    expect(fn () => $registry->validate(checksSchema: false))->not->toThrow(PasswordConfirmationConfigurationException::class);
});

test('validate throws when email verification is required without a verify route', function () {
    $registry = new FortressRegistry;
    $registry->register(
        Fortress::make()->id('default')->default()
            ->emailVerification(verifyRouteAction: false, isRequired: true)
    );

    expect(fn () => $registry->validate())
        ->toThrow(EmailVerificationConfigurationException::class, EmailVerificationConfigurationException::missingVerifyPage('default')->getMessage());
});

test('validate passes when email verification is fully configured', function () {
    $this->expectNotToPerformAssertions();

    $registry = new FortressRegistry;
    $registry->register(
        Fortress::make()->id('default')->default()->emailVerification(isRequired: true)
    );

    $registry->validate();
});

function registryWithGhostUsers(): FortressRegistry
{
    config()->set('auth.providers.ghost_users', ['driver' => 'eloquent', 'model' => GhostUser::class]);
    config()->set('auth.guards.ghost', ['driver' => 'session', 'provider' => 'ghost_users']);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->guard('ghost')->identifierType(Identifier::Username));

    return $registry;
}

test('validate passes before the table of the users is migrated', function () {
    // A fresh install boots the application to run `migrate`, before the table exists.
    registryWithGhostUsers()->validate();

    $this->assertFalse(Schema::hasTable('ghost_users'));
});

test('the columns are checked only when asked', function () {
    Schema::create('ghost_users', fn ($table) => $table->id());
    $registry = registryWithGhostUsers();

    $registry->validate(checksSchema: false);

    expect(fn () => $registry->validate())
        ->toThrow(IdentifierConfigurationException::class, IdentifierConfigurationException::missingColumn('default', GhostUser::class, 'username')->getMessage());
});

/**
 * Has the login column but no email column.
 */
function registryForALoginOnlyTable(Closure $configure): FortressRegistry
{
    Schema::create('login_only_users', function ($table): void {
        $table->id();
        $table->string('login')->unique();
        $table->string('password');
    });

    config()->set('auth.providers.login_only_users', [
        'driver' => 'eloquent',
        'model' => LoginOnlyUser::class,
    ]);
    config()->set('auth.guards.login-only', [
        'driver' => 'session',
        'provider' => 'login_only_users',
    ]);
    config()->set('auth.passwords.login_only_users', ['provider' => 'login_only_users', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);
    config()->set('auth.defaults.passwords', 'login_only_users');

    $registry = new FortressRegistry;
    $registry->register($configure(
        Fortress::make()->id('default')->default()->guard('login-only')->identifierType(Identifier::LoginName)->login()
    ));

    return $registry;
}

test('validate throws missing email column for a feature that sends email', function (Closure $feature) {
    expect(fn () => registryForALoginOnlyTable($feature)->validate())
        ->toThrow(IdentifierConfigurationException::class, IdentifierConfigurationException::missingEmailColumn('default', LoginOnlyUser::class)->getMessage());
})->with([
    'register' => [fn (Fortress $fortress): Fortress => $fortress->registration()],
    'forgot password' => [fn (Fortress $fortress): Fortress => $fortress->passwordReset(resetPasswordRouteAction: false)],
    'reset password' => [fn (Fortress $fortress): Fortress => $fortress->passwordReset(forgotPasswordRouteAction: false)],
    'required e-mail verification' => [fn (Fortress $fortress): Fortress => $fortress->emailVerification(isRequired: true)],
    'a plugin' => [fn (Fortress $fortress): Fortress => $fortress->sendsEmailsWhen('plans', fn (): bool => true)],
]);

test('validate does not need an email column when no feature sends email', function () {
    $this->expectNotToPerformAssertions();

    registryForALoginOnlyTable(fn (Fortress $fortress): Fortress => $fortress)->validate();
});

test('validate throws when new users must verify their email without a verify route', function (Closure $fortress) {
    $registry = new FortressRegistry;
    $registry->register($fortress());

    expect(fn () => $registry->validate())
        ->toThrow(EmailVerificationConfigurationException::class, EmailVerificationConfigurationException::missingVerifyPageForNewUsers('default', User::class)->getMessage());
})->with([
    'register' => [fn (): Fortress => Fortress::make()->id('default')->default()->registration()],
    'a plugin creating users' => [fn (): Fortress => Fortress::make()->id('default')->default()->createsUsersWhen('plans', fn (): bool => true)],
]);

test('validate passes when new users can verify their email', function (Closure $fortress) {
    $this->expectNotToPerformAssertions();

    $registry = new FortressRegistry;
    $registry->register($fortress());

    $registry->validate();
})->with([
    'with a verify route' => [fn (): Fortress => Fortress::make()->id('default')->default()->registration()->emailVerification(isRequired: false)],
    'no new users at all' => [fn (): Fortress => Fortress::make()->id('default')->default()->login()],
    'a plugin creating none' => [fn (): Fortress => Fortress::make()->id('default')->default()->createsUsersWhen('plans', fn (): bool => false)],
]);

test('validate passes for new users that do not verify their email', function () {
    $this->expectNotToPerformAssertions();

    $this->app['config']->set('auth.providers.unverified_users', ['driver' => 'eloquent', 'model' => UserWithoutEmailVerification::class]);
    $this->app['config']->set('auth.guards.unverified', ['driver' => 'session', 'provider' => 'unverified_users']);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->guard('unverified')->registration());

    $registry->validate();
});

test('validate leaves the verification email to guardian when laravel does not send it', function () {
    // Guardian sends it only for a fortress with a verify route, so nothing can fail.
    $this->expectNotToPerformAssertions();

    Event::forget(Registered::class);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->registration());

    $registry->validate();
});

test('validate throws when the framework package is not installed', function () {
    app(FrameworkResolver::class)->register(new UninstalledLivewireAdapter);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->livewire()->basic());

    expect(fn () => $registry->validate())
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::missingDependency(Framework::Livewire, 'livewire/livewire')->getMessage());
});

test('validate names the package of the framework in use', function () {
    app(FrameworkResolver::class)->register(new UninstalledInertiaAdapter);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->inertia()->basic());

    expect(fn () => $registry->validate())
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::missingDependency(Framework::Inertia, 'inertiajs/inertia-laravel')->getMessage());
});

test('validate ignores a missing framework package when every feature has its own route action', function () {
    $this->expectNotToPerformAssertions();

    app(FrameworkResolver::class)->register(new UninstalledLivewireAdapter);

    $registry = new FortressRegistry;
    $registry->register(
        Fortress::make()->id('default')->default()->livewire()->login(routeAction: fn (): string => 'my own login page')->logout()
    );

    $registry->validate();
});

test('validate passes without a database to check', function () {
    // A build (`php artisan optimize` in a Docker image) boots without a database.
    $this->app['config']->set('database.connections.unreachable', [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => 1,
        'database' => 'nowhere',
        'username' => 'nobody',
        'password' => '',
    ]);
    $this->app['config']->set('auth.providers.unreachable_users', ['driver' => 'eloquent', 'model' => UnreachableUser::class]);
    $this->app['config']->set('auth.guards.unreachable', ['driver' => 'session', 'provider' => 'unreachable_users']);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->guard('unreachable'));

    $this->expectNotToPerformAssertions();

    $registry->validate();
});

test('validate skips the model checks for a guard without a user provider', function () {
    $this->expectNotToPerformAssertions();

    Auth::extend('bare', fn (): BareGuard => new BareGuard);
    $this->app['config']->set('auth.guards.bare', ['driver' => 'bare']);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->guard('bare')->createsUsersWhen('plugin', fn (): bool => true));

    $registry->validate();
});

test('validate throws for a guard that is not defined', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->guard('missing'));

    expect(fn () => $registry->validate())
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::unknown('default', 'missing')->getMessage());
});

test('validate throws for a guard without a session on a fortress logging users in', function () {
    Auth::extend('bare', fn (): BareGuard => new BareGuard);
    $this->app['config']->set('auth.guards.bare', ['driver' => 'bare']);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->guard('bare')->login());

    expect(fn () => $registry->validate())
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::notStateful('default', 'bare', BareGuard::class)->getMessage());
});

test('validate throws for a prunable name given two classes', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->prunable('records', RecordingPrunable::class));
    $registry->register(Fortress::make()->admin()->prunable('records', new class extends RecordingPrunable {}));

    expect(fn () => $registry->validate())
        ->toThrow(PrunableConfigurationException::class, PrunableConfigurationException::nameTaken('default', 'admin', 'records')->getMessage());
});

function configuredPrunable(int $days): RecordingPrunable
{
    return new class($days) extends RecordingPrunable
    {
        public function __construct(public int $days) {}
    };
}

test('validate throws for a prunable name given one class configured two ways', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->prunable('records', configuredPrunable(30)));
    $registry->register(Fortress::make()->admin()->prunable('records', configuredPrunable(90)));

    expect(fn () => $registry->validate())
        ->toThrow(PrunableConfigurationException::class, PrunableConfigurationException::configuredDifferently('default', 'admin', 'records')->getMessage());
});

test('validate accepts a prunable configured the same way in several fortresses', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->prunable('records', configuredPrunable(30)));
    $registry->register(Fortress::make()->admin()->prunable('records', configuredPrunable(30)));

    $this->expectNotToPerformAssertions();

    $registry->validate();
});

test('validate accepts a prunable of one class in several fortresses', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->prunable('records', RecordingPrunable::class));
    $registry->register(Fortress::make()->admin()->prunable('records', RecordingPrunable::class));

    $this->expectNotToPerformAssertions();

    $registry->validate();
});

test('validate throws for a domain that is not a host', function (?string $domain) {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->domains([$domain]));

    expect(fn () => $registry->validate())
        ->toThrow(RouteConfigurationException::class, RouteConfigurationException::invalidDomain('default', (string) $domain)->getMessage());
})->with([
    'with a port' => ['localhost:8000'],
    'with a scheme' => ['https://app.test'],
    'with a path' => ['app.test/admin'],
    'empty' => [''],
    'not a string' => [null],
]);

test('validate throws for a domain given twice', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->domains(['app.test', 'app.test']));

    expect(fn () => $registry->validate())
        ->toThrow(RouteConfigurationException::class, RouteConfigurationException::duplicateDomain('default', 'app.test')->getMessage());
});

test('validate throws for a domain given twice in another case', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->domains(['app.test', 'App.test']));

    expect(fn () => $registry->validate())
        ->toThrow(RouteConfigurationException::class, RouteConfigurationException::duplicateDomain('default', 'app.test')->getMessage());
});

test('validate accepts hosts', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->domains(['app.test', 'admin.app.test']));

    $this->expectNotToPerformAssertions();

    $registry->validate();
});

test('validate throws for a domain with parameters', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->domains(['app.test', '{tenant}.app.test']));

    expect(fn () => $registry->validate())
        ->toThrow(RouteConfigurationException::class, RouteConfigurationException::invalidDomain('default', '{tenant}.app.test')->getMessage());
});

test('validate throws for an identifier whose mask is no template', function () {
    Guardian::registerIdentifiers(PresetMaskIdentifier::class);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->identifierType(PresetMaskIdentifier::Cnpj));

    expect(fn () => $registry->validate(checksSchema: false))
        ->toThrow(IdentifierConfigurationException::class, IdentifierConfigurationException::maskWithoutToken('default', PresetMaskIdentifier::class, 'cnpj')->getMessage());
});

test('validate accepts a mask that is a template', function () {
    Guardian::registerIdentifiers(CpfIdentifier::class);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->identifierType(CpfIdentifier::Cpf));

    $this->expectNotToPerformAssertions();

    $registry->validate(checksSchema: false);
});

test('validate throws when fortresses of the same users pause accounts differently', function (int $max, int $window, int|false $otherMax, int $otherWindow) {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->login(maxAttemptsPerAccount: $max, accountDecaySeconds: $window));
    $registry->register(Fortress::make()->basic('members')->path('members')->login(maxAttemptsPerAccount: $otherMax, accountDecaySeconds: $otherWindow));

    expect(fn () => $registry->validate())
        ->toThrow(LoginConfigurationException::class, LoginConfigurationException::accountPauseNotShared('default', 'members')->getMessage());
})->with([
    'another limit' => [3, 3600, 10, 3600],
    'another window' => [3, 3600, 3, 600],
    'one without the limit' => [3, 3600, false, 3600],
]);

test('validate accepts fortresses of the same users pausing accounts alike', function (int|false $max, int $window, int|false $otherMax, int $otherWindow) {
    $this->expectNotToPerformAssertions();

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->login(maxAttemptsPerAccount: $max, accountDecaySeconds: $window));
    $registry->register(Fortress::make()->basic('members')->path('members')->login(maxAttemptsPerAccount: $otherMax, accountDecaySeconds: $otherWindow));

    $registry->validate();
})->with([
    'alike' => [3, 600, 3, 600],
    'neither with the limit, in other windows' => [false, 3600, false, 600],
]);

test('validate ignores the account pause of a fortress without the login page', function () {
    $this->expectNotToPerformAssertions();

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->login(maxAttemptsPerAccount: 3));
    $registry->register(Fortress::make()->basic('members')->path('members')->login(false));

    $registry->validate();
});

test('validate accepts fortresses of other users pausing accounts differently', function () {
    $this->expectNotToPerformAssertions();

    $this->app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->login(maxAttemptsPerAccount: 3));
    $registry->register(Fortress::make()->admin()->guard('admin')->login(maxAttemptsPerAccount: 10));

    $registry->validate();
});

test('validate throws when fortresses share a guard but not their steps', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default());
    $registry->register(Fortress::make()->admin()->authenticationStep('terms', AcceptTermsStep::class));

    expect(fn () => $registry->validate())
        ->toThrow(AuthenticationStepConfigurationException::class, AuthenticationStepConfigurationException::stepsNotShared('default', 'admin', 'web')->getMessage());
});

test('validate throws when fortresses share a guard but their steps of a name are other classes', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->authenticationStep('terms', AcceptTermsStep::class));
    $registry->register(Fortress::make()->admin()->authenticationStep('terms', OtherTermsStep::class));

    expect(fn () => $registry->validate())
        ->toThrow(AuthenticationStepConfigurationException::class, AuthenticationStepConfigurationException::stepsNotShared('default', 'admin', 'web')->getMessage());
});

test('validate throws when fortresses share a guard but not the order of their steps', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()
        ->authenticationStep('terms', AcceptTermsStep::class)
        ->authenticationStep('other-terms', OtherTermsStep::class));
    $registry->register(Fortress::make()->admin()
        ->authenticationStep('other-terms', OtherTermsStep::class)
        ->authenticationStep('terms', AcceptTermsStep::class));

    expect(fn () => $registry->validate())
        ->toThrow(AuthenticationStepConfigurationException::class, AuthenticationStepConfigurationException::stepsNotShared('default', 'admin', 'web')->getMessage());
});

test('validate throws for one step instance under two names', function () {
    $fortress = Fortress::make()->basic()->default();
    $step = new AcceptTermsStep($fortress);

    $registry = new FortressRegistry;
    $registry->register($fortress->authenticationStep('terms', $step)->authenticationStep('other-terms', $step));

    expect(fn () => $registry->validate())
        ->toThrow(AuthenticationStepConfigurationException::class, AuthenticationStepConfigurationException::sharedInstance('default', 'terms', 'other-terms')->getMessage());
});

test('validate throws for one step instance in two fortresses', function () {
    $default = Fortress::make()->basic()->default();
    $step = new AcceptTermsStep($default);

    $registry = new FortressRegistry;
    $registry->register($default->authenticationStep('terms', $step));
    $registry->register(Fortress::make()->admin()->authenticationStep('terms', $step));

    expect(fn () => $registry->validate())
        ->toThrow(AuthenticationStepConfigurationException::class, AuthenticationStepConfigurationException::sharedAcrossFortresses('default', 'admin', 'terms')->getMessage());
});

test('validate passes when fortresses share a guard and their steps', function () {
    $this->expectNotToPerformAssertions();

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->authenticationStep('terms', AcceptTermsStep::class));
    $registry->register(Fortress::make()->admin()->authenticationStep('terms', AcceptTermsStep::class));

    $registry->validate();
});

test('validate passes when fortresses with other steps have their own guard', function () {
    $this->expectNotToPerformAssertions();

    $this->app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default());
    $registry->register(Fortress::make()->admin()->guard('admin')->authenticationStep('terms', AcceptTermsStep::class));

    $registry->validate();
});

test('validate throws for a password broker of another provider than the guard', function () {
    $this->app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $this->app['config']->set('auth.guards.admins', ['driver' => 'session', 'provider' => 'admins']);
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default());
    $registry->register(Fortress::make()->admin()->guard('admins'));

    expect(fn () => $registry->validate())
        ->toThrow(PasswordResetConfigurationException::class, PasswordResetConfigurationException::brokerOfAnotherProvider('admin', 'users', 'admins')->getMessage());
});

test('validate checks the broker of a fortress with only the reset page', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->passwordReset(forgotPasswordRouteAction: false, passwordBroker: 'missing'));

    expect(fn () => $registry->validate())
        ->toThrow(PasswordResetConfigurationException::class, PasswordResetConfigurationException::unknownBroker('default', 'missing')->getMessage());
});

test('validate throws for a password broker that is not defined', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->passwordReset(passwordBroker: 'missing'));

    expect(fn () => $registry->validate())
        ->toThrow(PasswordResetConfigurationException::class, PasswordResetConfigurationException::unknownBroker('default', 'missing')->getMessage());
});

test('validate does not compare the broker with a guard without a user provider', function () {
    $this->expectNotToPerformAssertions();

    Auth::extend('bare', fn (): BareGuard => new BareGuard);
    $this->app['config']->set('auth.guards.bare', ['driver' => 'bare']);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->guard('bare')->passwordReset());

    $registry->validate();
});

test('validate ignores the broker of a fortress without password reset', function () {
    $this->expectNotToPerformAssertions();

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->default()->passwordReset(forgotPasswordRouteAction: false, resetPasswordRouteAction: false, passwordBroker: 'missing'));

    $registry->validate();
});

test('two features showing the same page fail', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->feature(SamePageAsLoginFeature::class));

    expect(fn () => $registry->validate())
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::duplicatePage('default', 'login', LoginFeature::class, SamePageAsLoginFeature::class)->getMessage());
});

test('validate accepts fortresses on one domain', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->domain('app.test'));
    $registry->register(Fortress::make()->admin()->domain('app.test'));

    $this->expectNotToPerformAssertions();

    $registry->validate();
});

test('validate throws when the framework package of a page no other check reads is not installed', function () {
    app(FrameworkResolver::class)->register(new UninstalledLivewireAdapter);

    $registry = new FortressRegistry;
    $registry->register(
        Fortress::make()->id('default')->default()->livewire()->login(routeAction: fn (): string => 'my own login page')->emailVerification(isRequired: false)
    );

    expect(fn () => $registry->validate())
        ->toThrow(FrameworkConfigurationException::class, FrameworkConfigurationException::missingDependency(Framework::Livewire, 'livewire/livewire')->getMessage());
});

test('validate reads the columns on the connection of the model', function () {
    config()->set('database.connections.admins', ['driver' => 'sqlite', 'database' => ':memory:']);
    config()->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => OtherConnectionAdmin::class]);
    config()->set('auth.guards.admins', ['driver' => 'session', 'provider' => 'admins']);
    Schema::connection('admins')->create('admins', fn ($table) => $table->id());

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->guard('admins'));

    expect(fn () => $registry->validate())
        ->toThrow(IdentifierConfigurationException::class, IdentifierConfigurationException::missingColumn('default', OtherConnectionAdmin::class, 'email')->getMessage());
});

test('validate accepts a mask with only the letter or the any-character token', function (TokenMaskIdentifier $identifier) {
    Guardian::registerIdentifiers(TokenMaskIdentifier::class);

    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->basic()->identifierType($identifier));

    $this->expectNotToPerformAssertions();

    $registry->validate(checksSchema: false);
})->with([
    'letters' => [TokenMaskIdentifier::Letters],
    'any character' => [TokenMaskIdentifier::Anything],
]);

test('validate checks the core before the plugins, which may read it', function () {
    $registry = new FortressRegistry;
    $registry->register(Fortress::make()->id('default')->default()->guard('missing')->plugin(new class extends AbstractPlugin
    {
        public function getId(): string
        {
            return 'reads-the-model';
        }

        public function validate(Fortress $fortress): void
        {
            $fortress->getUserModelClass();
        }
    }));

    expect(fn () => $registry->validate())
        ->toThrow(GuardConfigurationException::class, GuardConfigurationException::unknown('default', 'missing')->getMessage());
});
