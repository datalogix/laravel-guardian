<?php

namespace Datalogix\Guardian\Tests\Unit\Exceptions;

use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\AuthenticatedRequirementConfigurationException;
use Datalogix\Guardian\Exceptions\AuthenticationStepConfigurationException;
use Datalogix\Guardian\Exceptions\AuthenticationStepNotPendingException;
use Datalogix\Guardian\Exceptions\ConfigurationException;
use Datalogix\Guardian\Exceptions\EmailVerificationConfigurationException;
use Datalogix\Guardian\Exceptions\EmailVerificationException;
use Datalogix\Guardian\Exceptions\EnumRegistrationConfigurationException;
use Datalogix\Guardian\Exceptions\FacadeConfigurationException;
use Datalogix\Guardian\Exceptions\FeatureConfigurationException;
use Datalogix\Guardian\Exceptions\FortressIdConfigurationException;
use Datalogix\Guardian\Exceptions\FortressRegistryConfigurationException;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Exceptions\GuardConfigurationException;
use Datalogix\Guardian\Exceptions\GuardianException;
use Datalogix\Guardian\Exceptions\IdentifierConfigurationException;
use Datalogix\Guardian\Exceptions\IdentifierValueMissingException;
use Datalogix\Guardian\Exceptions\LoginConfigurationException;
use Datalogix\Guardian\Exceptions\MiddlewareConfigurationException;
use Datalogix\Guardian\Exceptions\PasswordConfirmationConfigurationException;
use Datalogix\Guardian\Exceptions\PasswordResetConfigurationException;
use Datalogix\Guardian\Exceptions\PluginConfigurationException;
use Datalogix\Guardian\Exceptions\PrunableConfigurationException;
use Datalogix\Guardian\Exceptions\RegistrationConfigurationException;
use Datalogix\Guardian\Exceptions\RouteConfigurationException;
use Datalogix\Guardian\Exceptions\TableConfigurationException;
use Datalogix\Guardian\Exceptions\UnsavedUserException;
use Datalogix\Guardian\Features\LoginFeature;
use Exception;
use Illuminate\Validation\ValidationException;
use ReflectionClass;

// The text of every message, in one place: the tests elsewhere build the one they expect with the same method.
test('the message names what to fix', function (Exception $exception, string $message) {
    expect($exception->getMessage())->toBe($message);
})->with([
    'AuthenticatedRequirementConfigurationException::unknownPosition' => [AuthenticatedRequirementConfigurationException::unknownPosition('default', 'accept-terms', 'missing'), 'The authenticated requirement [accept-terms] of the fortress [default] cannot be placed next to [missing]: there is no such requirement.'],
    'AuthenticationStepConfigurationException::unknown' => [AuthenticationStepConfigurationException::unknown('default', 'terms'), 'The fortress [default] has no authentication step [terms].'],
    'AuthenticationStepConfigurationException::invalidTimeout' => [AuthenticationStepConfigurationException::invalidTimeout('default', 30), 'The authentication step timeout of the fortress [default] is [30]: give `authenticationStepTimeoutSeconds()` at least 1 second, or `false` for no limit.'],
    'AuthenticationStepConfigurationException::unknownPosition' => [AuthenticationStepConfigurationException::unknownPosition('default', 'terms', 'missing'), 'The authentication step [terms] of the fortress [default] cannot be placed next to [missing]: there is no such step.'],
    'AuthenticationStepConfigurationException::sharedAcrossFortresses' => [AuthenticationStepConfigurationException::sharedAcrossFortresses('default', 'admin', 'terms'), 'The fortresses [default] and [admin] were given the same instance of the authentication step [terms]. Make one per fortress: a step keeps the fortress it was made with.'],
    'AuthenticationStepConfigurationException::sharedInstance' => [AuthenticationStepConfigurationException::sharedInstance('default', 'terms', 'other-terms'), 'The authentication steps [terms] and [other-terms] of the fortress [default] are the same instance: give each name its own, or a class that is not a singleton.'],
    'AuthenticationStepNotPendingException::forStep' => [AuthenticationStepNotPendingException::forStep('default', 'terms'), 'No login of the fortress [default] is waiting on the authentication step [terms] for this user.'],
    'EmailVerificationConfigurationException::notNotifiable' => [EmailVerificationConfigurationException::notNotifiable('App\\Models\\User'), 'The model [App\\Models\\User] must use the `Notifiable` trait to receive the verification e-mail.'],
    'EmailVerificationConfigurationException::missingPromptPage' => [EmailVerificationConfigurationException::missingPromptPage('default'), 'The fortress [default] requires e-mail verification (`isRequired: true`) without its prompt page (`promptRouteAction: false`): users with an unverified e-mail would get in, as the requirement has no page to send them to. Turn the prompt on, or pass `isRequired: false`.'],
    'EmailVerificationConfigurationException::missingVerifyPage' => [EmailVerificationConfigurationException::missingVerifyPage('default'), 'The fortress [default] requires e-mail verification (`isRequired: true`) without its verify page (`verifyRouteAction: false`): no verification e-mail could be sent, and its users would be stuck on the prompt.'],
    'EmailVerificationConfigurationException::missingVerifyPageForNewUsers' => [EmailVerificationConfigurationException::missingVerifyPageForNewUsers('default', 'App\\Models\\User'), 'The fortress [default] registers [App\\Models\\User] users, which implement `MustVerifyEmail`, without the verify page of `emailVerification()`: the verification e-mail Laravel sends them would link to a route that does not exist.'],
    'EmailVerificationException::rateLimited' => [EmailVerificationException::rateLimited(30), 'The verification e-mail can be sent again in 30 seconds.'],
    'EnumRegistrationConfigurationException::notAnEnumOf' => [EnumRegistrationConfigurationException::notAnEnumOf('App\\Enums\\Plan', AccountEventType::class), '[App\\Enums\\Plan] must be an enum implementing [Datalogix\\Guardian\\Contracts\\AccountEventType].'],
    'EnumRegistrationConfigurationException::notStringBacked' => [EnumRegistrationConfigurationException::notStringBacked('App\\Enums\\Plan'), '[App\\Enums\\Plan] must be backed by strings: its values are kept as strings, like the column of an identifier.'],
    'EnumRegistrationConfigurationException::valueInUse' => [EnumRegistrationConfigurationException::valueInUse('plan_changed', 'App\\Enums\\Plan', 'App\\Enums\\Billing'), 'The value [plan_changed] of [App\\Enums\\Plan] is already used by [App\\Enums\\Billing].'],
    'FacadeConfigurationException::configurationMethodCalled' => [FacadeConfigurationException::configurationMethodCalled('login'), '`Guardian::login()` would change the fortress of the current request, which serves the next ones too. Configure the fortress where it is registered.'],
    'FeatureConfigurationException::duplicate' => [FeatureConfigurationException::duplicate('default', 'App\\Features\\Plans'), 'The fortress [default] already has the feature [App\\Features\\Plans]: add each feature once.'],
    'FeatureConfigurationException::unknown' => [FeatureConfigurationException::unknown('default', 'App\\Features\\Plans'), 'The fortress [default] has no feature [App\\Features\\Plans]. Add it with `feature()`.'],
    'FeatureConfigurationException::duplicatePage' => [FeatureConfigurationException::duplicatePage('default', 'login', 'App\\Features\\Plans', 'App\\Features\\Billing'), 'The features [App\\Features\\Plans] and [App\\Features\\Billing] of the fortress [default] both show the page [login]: each page has one feature.'],
    'FeatureConfigurationException::extendsCore' => [FeatureConfigurationException::extendsCore('default', 'App\\Features\\Plans', LoginFeature::class), 'The feature [App\\Features\\Plans] of the fortress [default] extends the core feature [Datalogix\\Guardian\\Features\\LoginFeature]: use `replaceFeature(Datalogix\\Guardian\\Features\\LoginFeature::class, App\\Features\\Plans::class)` instead of adding it.'],
    'FeatureConfigurationException::replacedBeforeAdded' => [FeatureConfigurationException::replacedBeforeAdded('default', 'App\\Features\\Plans', 'App\\Features\\Plans2'), 'The fortress [default] replaces the feature [App\\Features\\Plans] with [App\\Features\\Plans2], so it cannot be added as an instance of [App\\Features\\Plans]: add an instance of the replacement, or its class.'],
    'FeatureConfigurationException::aliasIsSlug' => [FeatureConfigurationException::aliasIsSlug('default', 'login', '/login'), 'The alias [/login] of the page [login] of the fortress [default] is its own path: give another one.'],
    'FeatureConfigurationException::notASubclass' => [FeatureConfigurationException::notASubclass('default', 'App\\Features\\Plans', 'App\\Features\\Plans2'), 'The feature [App\\Features\\Plans2] cannot replace [App\\Features\\Plans] in the fortress [default]: it must extend it.'],
    'FeatureConfigurationException::notAFeature' => [FeatureConfigurationException::notAFeature('default', 'App\\Http\\Responses\\Plans'), 'The class [App\\Http\\Responses\\Plans] given to the fortress [default] is not a feature: it must extend [Datalogix\\Guardian\\Features\\Feature].'],
    'FortressIdConfigurationException::missing' => [FortressIdConfigurationException::missing(), 'A fortress has been registered without an `id()`.'],
    'FortressRegistryConfigurationException::unknown' => [FortressRegistryConfigurationException::unknown('panel', ['default', 'admin']), 'No fortress with the id [panel] has been registered. Registered: [default], [admin].'],
    'FortressRegistryConfigurationException::duplicate' => [FortressRegistryConfigurationException::duplicate('panel'), 'A fortress with the id [panel] has already been registered.'],
    'FortressIdConfigurationException::invalid' => [FortressIdConfigurationException::invalid('panel'), 'The fortress id [panel] may only have letters, digits, dashes and underscores.'],
    'FortressIdConfigurationException::reserved' => [FortressIdConfigurationException::reserved('guard'), 'The fortress id [guard] is reserved: Guardian keeps the session data shared by the fortresses of a guard under `guardian.guard.`.'],
    'FortressIdConfigurationException::tooLong' => [FortressIdConfigurationException::tooLong('panel', 20), 'The fortress id [panel] exceeds the maximum length of 20 characters: the plugins keep it in columns of that size.'],
    'FortressRegistryConfigurationException::noneRegistered' => [FortressRegistryConfigurationException::noneRegistered(), 'No fortress has been registered: register one with `Guardian::registerFortress()`.'],
    'FortressRegistryConfigurationException::noDefault' => [FortressRegistryConfigurationException::noDefault(), 'No fortress is the default: give one the [default] id, or call `default()` on it.'],
    'FortressRegistryConfigurationException::multipleDefaults' => [FortressRegistryConfigurationException::multipleDefaults(['one', 'two']), 'The fortresses [one], [two] are all the default: only one may be. Call `default(false)` on the others.'],
    'FortressRegistryConfigurationException::registeredTooLate' => [FortressRegistryConfigurationException::registeredTooLate('default'), 'The fortress [default] was registered after Guardian booted: it would have no routes and go unchecked. Register it in the `boot()` of a service provider.'],
    'FortressRegistryConfigurationException::routeCollision' => [FortressRegistryConfigurationException::routeCollision('default', 'admin', 'GET /login'), 'The fortresses [default] and [admin] both register [GET /login]. The last one would silently take the page of the other: give one of them its own `path()` or `domain()`.'],
    'RegistrationConfigurationException::invalidFieldName' => [RegistrationConfigurationException::invalidFieldName('default', 'address.city'), 'The registration field [address.city] of the fortress [default] has an invalid name: it becomes the key of `fields.address.city`, so give it a name that is not empty, without `.` or `*`.'],
    'RouteConfigurationException::duplicateRoute' => [RouteConfigurationException::duplicateRoute('default', 'GET /login'), 'The fortress [default] registers [GET /login] twice. The last one would silently take the page of the other: give one of them its own `routeSlug:`.'],
    'RouteConfigurationException::invalidDomain' => [RouteConfigurationException::invalidDomain('default', 'app.test/admin'), 'The fortress [default] has the domain [app.test/admin]: give only the host, like `app.test`, without a scheme, a port, a path or parameters, as the routes are matched against the host alone.'],
    'RouteConfigurationException::duplicateDomain' => [RouteConfigurationException::duplicateDomain('default', 'app.test/admin'), 'The fortress [default] has the domain [app.test/admin] twice: give each domain once.'],
    'RouteConfigurationException::duplicateName' => [RouteConfigurationException::duplicateName('default', 'plans'), 'The fortress [default] names two routes [plans]. Its URL would silently lead to the last one: give one of them its own `routeName:`.'],
    'RouteConfigurationException::nameTakenByApplication' => [RouteConfigurationException::nameTakenByApplication('default', 'auth.login'), 'The fortress [default] names a route [auth.login], which a route of the application already has. Its links would silently lead to the route of the application: rename the route of the application.'],
    'RouteConfigurationException::takenByApplication' => [RouteConfigurationException::takenByApplication('default', 'GET /login'), 'The fortress [default] registers [GET /login], which a route of the application already has. The fortress would silently take its page: give the fortress its own `path()` or `domain()`, or move the route of the application.'],
    'FrameworkConfigurationException::unknown' => [FrameworkConfigurationException::unknown('vue'), 'The `guardian.framework` config is [\'vue\'], which is not a framework. Use [inertia], [livewire] or a case of [Datalogix\\Guardian\\Enums\\Framework].'],
    'FrameworkConfigurationException::noAdapter' => [FrameworkConfigurationException::noAdapter(Framework::Inertia), 'No adapter has been registered for the [inertia] framework: register one with `app(FrameworkResolver::class)->register()`.'],
    'FrameworkConfigurationException::unknownPage' => [FrameworkConfigurationException::unknownPage(Framework::Inertia, 'login'), 'The [inertia] framework has no page [login]: add it with `addPages()` of its adapter.'],
    'FrameworkConfigurationException::missingDependency' => [FrameworkConfigurationException::missingDependency(Framework::Inertia, 'inertiajs/inertia-laravel'), 'The [inertia] framework integration requires the [inertiajs/inertia-laravel] package, which is not installed. Run `composer require inertiajs/inertia-laravel`, or pass your own route action to every feature you enable.'],
    'FrameworkConfigurationException::layoutsUnsupported' => [FrameworkConfigurationException::layoutsUnsupported('default'), 'The fortress [default] sets layouts, which only the Livewire pages read: the Inertia pages choose their own, in the components the fortress renders. Remove the layouts from it.'],
    'FrameworkConfigurationException::missingLinesFile' => [FrameworkConfigurationException::missingLinesFile('resources/lines.json'), 'The lines file of the Inertia pages [resources/lines.json] does not exist: give the path of a JSON list of lines.'],
    'FrameworkConfigurationException::invalidLinesFile' => [FrameworkConfigurationException::invalidLinesFile('resources/lines.json'), 'The lines file of the Inertia pages [resources/lines.json] is not a JSON list of strings, like `["Log in", "Email"]`.'],
    'FrameworkConfigurationException::persistentMiddlewareTooLate' => [FrameworkConfigurationException::persistentMiddlewareTooLate('default'), 'The fortress [default] is already registered: its persistent middleware has been handed to the front-end. Add persistent middleware before, in the fortress\'s chain or in a plugin\'s `register()`.'],
    'GuardConfigurationException::noUserProvider' => [GuardConfigurationException::noUserProvider('default', 'web', 'App\\Guards\\Token'), 'The fortress [default] uses the guard [web] ([App\\Guards\\Token]), which has no user provider: use a guard with `getProvider()`, like one of the `session` driver.'],
    'GuardConfigurationException::unknown' => [GuardConfigurationException::unknown('default', 'web'), 'The fortress [default] uses the guard [web], which is not defined in `auth.guards`.'],
    'GuardConfigurationException::notStateful' => [GuardConfigurationException::notStateful('default', 'web', 'App\\Guards\\Token'), 'The fortress [default] logs users in with the guard [web] ([App\\Guards\\Token]), which does not keep them in the session: use a guard of the `session` driver.'],
    'GuardConfigurationException::sessionsOfAnotherGuard' => [GuardConfigurationException::sessionsOfAnotherGuard('default', 'web', 'api'), 'The route checks the sessions of the fortress [default], whose guard is [web], but authenticates with [api]: use `auth:web` before it, or the fortress of that guard.'],
    'AuthenticationStepConfigurationException::stepsNotShared' => [AuthenticationStepConfigurationException::stepsNotShared('default', 'admin', 'web'), 'The fortresses [default] and [admin] share the guard [web] but not their authentication steps: a user logged in to one is logged in to the other, without its steps. Give them the same steps, or each its own `guard()`.'],
    'GuardConfigurationException::nameTooLong' => [GuardConfigurationException::nameTooLong('default', 'web', 20), 'The guard name [web] of the fortress [default] exceeds the maximum length of 20 characters: the plugins keep it in `auth_guard` columns of that size.'],
    'GuardConfigurationException::providerWithoutModel' => [GuardConfigurationException::providerWithoutModel('default', 'web', 'App\\Providers\\Users'), 'The fortress [default] uses the guard [web], whose user provider [App\\Providers\\Users] has no `getModel()`: use one of the `eloquent` driver.'],
    'IdentifierConfigurationException::missingColumn' => [IdentifierConfigurationException::missingColumn('default', 'App\\Models\\User', 'cpf'), 'The users of the fortress [default] log in with the identifier [cpf], but the model [App\\Models\\User] has no [cpf] column: add it, or give the fortress another `identifierType()`.'],
    'IdentifierConfigurationException::missingEmailColumn' => [IdentifierConfigurationException::missingEmailColumn('default', 'App\\Models\\User'), 'The fortress [default] e-mails its users, like for the registration, password reset or e-mail verification, but the model [App\\Models\\User] has no [email] column.'],
    'IdentifierConfigurationException::maskWithoutToken' => [IdentifierConfigurationException::maskWithoutToken('default', 'App\\Enums\\Document', 'cpf'), 'The identifier [App\\Enums\\Document] of the fortress [default] has the mask [cpf], without `9`, `a` or `*`: give the template of an Alpine `x-mask`, like `999.999.999-99`, not the name of a preset.'],
    'IdentifierValueMissingException::forUser' => [IdentifierValueMissingException::forUser('default', 'cpf', 42), 'The user [42] has no [cpf], the identifier of the fortress [default]: no password reset link can be made for it. Fill it in, or give the fortress an `identifierType()` every user has.'],
    'LoginConfigurationException::invalidAccountDecay' => [LoginConfigurationException::invalidAccountDecay('default', 0), 'The account decay of the fortress [default] is [0]: give `accountDecaySeconds` in `login()` at least 1 second.'],
    'LoginConfigurationException::accountPauseNotShared' => [LoginConfigurationException::accountPauseNotShared('default', 'admin'), 'The fortresses [default] and [admin] log in the same users with the same guard, so they share the pause of an account, but not its limit: give them the same `maxAttemptsPerAccount` and `accountDecaySeconds` in `login()`.'],
    'MiddlewareConfigurationException::unknownPosition' => [MiddlewareConfigurationException::unknownPosition('default', 'tenant', 'billing'), 'The authenticated middleware [tenant] of the fortress [default] cannot be placed next to [billing]: there is no such middleware.'],
    'MiddlewareConfigurationException::requirementsReserved' => [MiddlewareConfigurationException::requirementsReserved('default'), 'The fortress [default] cannot replace or remove the authenticated middleware [authenticated-requirements]: remove a requirement with `withoutAuthenticatedRequirement()`.'],
    'MiddlewareConfigurationException::persistentClosure' => [MiddlewareConfigurationException::persistentClosure('default', 'tenant'), 'The authenticated middleware [tenant] of the fortress [default] is persistent but given as a closure: Livewire takes persistent middleware when the fortress is registered, so give its name.'],
    'PasswordConfirmationConfigurationException::missing' => [PasswordConfirmationConfigurationException::missing('default', 'App\\Features\\Plans'), 'The fortress [default] turns on [App\\Features\\Plans], which asks for the password to be confirmed first, without `passwordConfirmation()`: its users could never use it.'],
    'PasswordConfirmationConfigurationException::sharedConfirmationOnAnotherGuard' => [PasswordConfirmationConfigurationException::sharedConfirmationOnAnotherGuard('admin', 'admin', 'password.confirm'), "The fortress [admin], whose guard [admin] is not the default one, asks for the password with [password.confirm], which reads the confirmation every guard of the session shares: one confirmed on another guard would pass it. Leave out `passwordConfirmation(middlewareName: ...)` to use Guardian's middleware, which keeps it per guard."],
    'PasswordResetConfigurationException::brokerOfAnotherProvider' => [PasswordResetConfigurationException::brokerOfAnotherProvider('default', 'admins', 'admin'), 'The fortress [default] resets passwords with the broker [admins], whose provider is not the one of its guard [admin]: give `passwordReset(passwordBroker: ...)` a broker of `auth.passwords` with that provider.'],
    'PasswordResetConfigurationException::unknownBroker' => [PasswordResetConfigurationException::unknownBroker('default', 'admins'), 'The fortress [default] resets passwords with the broker [admins], which is not defined in `auth.passwords`.'],
    'PluginConfigurationException::duplicate' => [PluginConfigurationException::duplicate('default', 'plans'), 'The fortress [default] already has a plugin with the id [plans]: add each plugin once.'],
    'PluginConfigurationException::sharedAcrossFortresses' => [PluginConfigurationException::sharedAcrossFortresses('default', 'admin', 'plans'), 'The fortresses [default] and [admin] were given the same instance of the plugin [plans]. Make one per fortress: a plugin keeps the fortress it was added to.'],
    'PluginConfigurationException::positionalArguments' => [PluginConfigurationException::positionalArguments('App\\Plugins\\Plans'), 'The options of [App\\Plugins\\Plans] go by name, like `make(trial: true)`: positional arguments would be ignored.'],
    'PluginConfigurationException::unknownOptions' => [PluginConfigurationException::unknownOptions('App\\Plugins\\Plans', ['trail', 'pages']), '[App\\Plugins\\Plans] takes no option [trail, pages]: neither its constructor nor its `configure()` has it.'],
    'PluginConfigurationException::unknown' => [PluginConfigurationException::unknown('default', 'App\\Plugins\\Plans'), 'The fortress [default] has no plugin [App\\Plugins\\Plans]. Add it with `plugin()`.'],
    'PrunableConfigurationException::nameTaken' => [PrunableConfigurationException::nameTaken('default', 'admin', 'plans'), 'The fortresses [default] and [admin] give the prunable [plans] different classes: `guardian:prune` runs one per name, so give them different names.'],
    'PrunableConfigurationException::configuredDifferently' => [PrunableConfigurationException::configuredDifferently('default', 'admin', 'plans'), 'The fortresses [default] and [admin] configure the prunable [plans] differently: `guardian:prune` runs one per name, so give them different names, or read the configuration of each fortress in `prune()`.'],
    'TableConfigurationException::missingColumns' => [TableConfigurationException::missingColumns('plans', ['name', 'plan']), 'A [plans] table already exists but is missing the columns [name], [plan] Guardian expects. Rename or drop the pre-existing table so this migration can create its own.'],
    'TableConfigurationException::missingUsersTable' => [TableConfigurationException::missingUsersTable('plans', '`guardian.tables.users`'), 'The users table [plans], of `guardian.tables.users`, does not exist: create it before running this migration, or point `guardian.tables.users` to the right one.'],
    'UnsavedUserException::cannotBeForgotten' => [UnsavedUserException::cannotBeForgotten('App\\Models\\User'), 'Only a saved user can be forgotten: [App\\Models\\User] has no key.'],
]);

test('every exception is a guardian or a validation one', function () {
    expect((new ReflectionClass(GuardianException::class))->isAbstract())->toBeTrue();

    $offenders = [];

    foreach (glob(__DIR__.'/../../../src/Exceptions/*.php') as $file) {
        $class = 'Datalogix\\Guardian\\Exceptions\\'.basename($file, '.php');

        if ($class !== GuardianException::class && ! is_subclass_of($class, GuardianException::class) && ! is_subclass_of($class, ValidationException::class)) {
            $offenders[] = $class;
        }
    }

    expect($offenders)->toBe([]);
});

test('every configuration exception extends the configuration base', function () {
    $offenders = [];

    foreach (glob(__DIR__.'/../../../src/Exceptions/*ConfigurationException.php') as $file) {
        $class = 'Datalogix\\Guardian\\Exceptions\\'.basename($file, '.php');

        if ($class !== ConfigurationException::class && ! is_subclass_of($class, ConfigurationException::class)) {
            $offenders[] = $class;
        }
    }

    expect($offenders)->toBe([]);
});

test('configuration errors share a base apart from those of a request', function () {
    expect(FortressIdConfigurationException::missing())->toBeInstanceOf(ConfigurationException::class)
        ->and(AuthenticationStepConfigurationException::unknown('app', 'terms'))->toBeInstanceOf(ConfigurationException::class)
        ->and(AuthenticationStepNotPendingException::forStep('app', 'terms'))->not->toBeInstanceOf(ConfigurationException::class)
        ->and(EmailVerificationException::rateLimited(30))->not->toBeInstanceOf(ConfigurationException::class)
        ->and(IdentifierValueMissingException::forUser('default', 'cpf', 42))->not->toBeInstanceOf(ConfigurationException::class);
});
