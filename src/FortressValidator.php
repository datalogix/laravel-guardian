<?php

namespace Datalogix\Guardian;

use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\AuthenticationStepConfigurationException;
use Datalogix\Guardian\Exceptions\EmailVerificationConfigurationException;
use Datalogix\Guardian\Exceptions\FeatureConfigurationException;
use Datalogix\Guardian\Exceptions\FortressRegistryConfigurationException;
use Datalogix\Guardian\Exceptions\GuardConfigurationException;
use Datalogix\Guardian\Exceptions\IdentifierConfigurationException;
use Datalogix\Guardian\Exceptions\LoginConfigurationException;
use Datalogix\Guardian\Exceptions\PasswordConfirmationConfigurationException;
use Datalogix\Guardian\Exceptions\PasswordResetConfigurationException;
use Datalogix\Guardian\Exceptions\PluginConfigurationException;
use Datalogix\Guardian\Exceptions\PrunableConfigurationException;
use Datalogix\Guardian\Exceptions\RouteConfigurationException;
use Datalogix\Guardian\Http\Middleware\RequirePassword;
use Datalogix\Guardian\Support\Security\AccountLoginLimiter;
use Datalogix\Guardian\Support\VerificationEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * What the fortresses can only be checked for together, once every one is registered: run by
 * `FortressRegistry::validate()`.
 */
class FortressValidator
{
    /**
     * @param  array<string, Fortress>  $fortresses
     */
    public function __construct(protected array $fortresses) {}

    /**
     * The core first, as the `validate()` of a plugin may read it; the schema last, the only check querying the
     * database.
     */
    public function validate(bool $checksSchema = true): void
    {
        if ($this->fortresses === []) {
            throw FortressRegistryConfigurationException::noneRegistered();
        }

        $defaults = array_filter(
            $this->fortresses,
            fn (Fortress $fortress): bool => $fortress->isDefault()
        );

        if (count($defaults) === 0) {
            throw FortressRegistryConfigurationException::noDefault();
        }

        if (count($defaults) > 1) {
            throw FortressRegistryConfigurationException::multipleDefaults(array_keys($defaults));
        }

        $this->validateDomains();
        $this->validateGuards();
        $this->validateSharedSteps();
        $this->validateStepInstances();
        $this->validateSharedAccountPauses();
        $this->validatePasswordBrokers();
        $this->validatePasswordConfirmation();
        $this->validatePages();
        $this->validatePrunables();
        $this->validateFrameworks();
        $this->validateEmailVerification();
        $this->validateVerificationOfNewUsers();
        $this->validateIdentifierMasks();

        $this->validatePluginInstances();

        foreach ($this->fortresses as $fortress) {
            foreach ($fortress->getPlugins() as $plugin) {
                $plugin->validate($fortress);
            }
        }

        if ($checksSchema) {
            $this->validateIdentifierColumns();
        }
    }

    /**
     * A pause shared with other limits would pause an account in one fortress without telling its user, and a login
     * page that never pauses would go on trying the passwords of an account the others pause.
     */
    protected function validateSharedAccountPauses(): void
    {
        $limiter = app(AccountLoginLimiter::class);
        $first = [];

        foreach ($this->fortresses as $fortress) {
            if (! $fortress->getLoginFeature()->isEnabled()) {
                continue;
            }

            $settings = $fortress->getLoginSettings();
            [$other, $otherSettings] = $first[$limiter->scope($fortress)] ??= [$fortress, $settings];

            if ($otherSettings->maxAttemptsPerAccount !== $settings->maxAttemptsPerAccount
                || ($settings->maxAttemptsPerAccount !== false && $otherSettings->accountDecaySeconds !== $settings->accountDecaySeconds)) {
                throw LoginConfigurationException::accountPauseNotShared($other->getId(), $fortress->getId());
            }
        }
    }

    protected function validateDomains(): void
    {
        foreach ($this->fortresses as $fortress) {
            $seen = [];

            foreach ($fortress->getDomains() as $domain) {
                if ($domain === '' || preg_match('#[/:{}]#', $domain) === 1) {
                    throw RouteConfigurationException::invalidDomain($fortress->getId(), $domain);
                }

                if (isset($seen[$domain])) {
                    throw RouteConfigurationException::duplicateDomain($fortress->getId(), $domain);
                }

                $seen[$domain] = true;
            }
        }
    }

    protected function validateGuards(): void
    {
        foreach ($this->fortresses as $fortress) {
            $guard = $fortress->getGuard();

            if (! is_array(config("auth.guards.{$guard}"))) {
                throw GuardConfigurationException::unknown($fortress->getId(), $guard);
            }

            if (! $fortress->logsUsersIn()) {
                continue;
            }

            $auth = $fortress->auth();

            if (! $auth instanceof StatefulGuard) {
                throw GuardConfigurationException::notStateful($fortress->getId(), $guard, $auth::class);
            }
        }
    }

    /**
     * A plugin keeps the fortress it was added to: the same instance in another would act on the first one.
     */
    protected function validatePluginInstances(): void
    {
        $owners = [];

        foreach ($this->fortresses as $fortress) {
            foreach ($fortress->getPlugins() as $plugin) {
                $owner = $owners[spl_object_id($plugin)] ??= $fortress->getId();

                if ($owner !== $fortress->getId()) {
                    throw PluginConfigurationException::sharedAcrossFortresses($owner, $fortress->getId(), $plugin->getId());
                }
            }
        }
    }

    /**
     * Logged in to one, a user is logged in to every fortress of the guard: the steps of each must have run.
     */
    protected function validateSharedSteps(): void
    {
        $first = [];

        foreach ($this->fortresses as $fortress) {
            // In their order too: the same login must not run them in another one depending on the fortress.
            $steps = array_map(fn (object $step): string => $step::class, $fortress->getAuthenticationSteps());

            [$other, $otherSteps] = $first[$fortress->getGuard()] ??= [$fortress, $steps];

            if ($otherSteps !== $steps) {
                throw AuthenticationStepConfigurationException::stepsNotShared($other->getId(), $fortress->getId(), $fortress->getGuard());
            }
        }
    }

    /**
     * A step finds the login waiting on it by its name in the fortress: under two names, it would find only the first.
     */
    protected function validateStepInstances(): void
    {
        $owners = [];

        foreach ($this->fortresses as $fortress) {
            foreach ($fortress->getAuthenticationSteps() as $name => $step) {
                [$owner, $other] = $owners[spl_object_id($step)] ??= [$fortress, $name];

                if ($owner !== $fortress) {
                    throw AuthenticationStepConfigurationException::sharedAcrossFortresses($owner->getId(), $fortress->getId(), $name);
                }

                if ($other !== $name) {
                    throw AuthenticationStepConfigurationException::sharedInstance($fortress->getId(), $other, $name);
                }
            }
        }
    }

    protected function validatePasswordBrokers(): void
    {
        foreach ($this->fortresses as $fortress) {
            if (! $fortress->getForgotPasswordFeature()->isEnabled() && ! $fortress->getResetPasswordFeature()->isEnabled()) {
                continue;
            }

            $broker = $fortress->getPasswordBroker() ?? config('auth.defaults.passwords');

            if (! is_array(config("auth.passwords.{$broker}"))) {
                throw PasswordResetConfigurationException::unknownBroker($fortress->getId(), (string) $broker);
            }

            // A broker of another provider would look the users up, and reset their passwords, in another table.
            $guardProvider = config("auth.guards.{$fortress->getGuard()}.provider");

            if ($guardProvider !== null && config("auth.passwords.{$broker}.provider") !== $guardProvider) {
                throw PasswordResetConfigurationException::brokerOfAnotherProvider($fortress->getId(), $broker, $fortress->getGuard());
            }
        }
    }

    /**
     * Laravel's `password.confirm` reads one confirmation for every guard of the session: on a fortress of another
     * guard, one confirmed on the default guard would pass it.
     */
    protected function validatePasswordConfirmation(): void
    {
        foreach ($this->fortresses as $fortress) {
            $middlewareName = $fortress->getPasswordConfirmationMiddlewareName();

            if ($fortress->getConfirmPasswordFeature()->isEnabled()
                && ! RequirePassword::matches($middlewareName)
                && $fortress->getGuard() !== config('auth.defaults.guard')) {
                throw PasswordConfirmationConfigurationException::sharedConfirmationOnAnotherGuard($fortress->getId(), $fortress->getGuard(), $middlewareName);
            }
        }
    }

    protected function validateEmailVerification(): void
    {
        foreach ($this->fortresses as $fortress) {
            if (! $fortress->isEmailVerificationRequired()) {
                continue;
            }

            if (! $fortress->getEmailVerificationPromptFeature()->isEnabled()) {
                throw EmailVerificationConfigurationException::missingPromptPage($fortress->getId());
            }

            if (! $fortress->getVerifyEmailFeature()->isEnabled()) {
                throw EmailVerificationConfigurationException::missingVerifyPage($fortress->getId());
            }
        }
    }

    /**
     * Laravel's `SendEmailVerificationNotification`, when registered, e-mails new `MustVerifyEmail` users a link to the
     * verify page, in place of Guardian: a fortress creating them needs that page.
     */
    protected function validateVerificationOfNewUsers(): void
    {
        if (! VerificationEmail::isSentByLaravel()) {
            return;
        }

        foreach ($this->fortresses as $fortress) {
            if (! $fortress->createsUsers() || $fortress->getVerifyEmailFeature()->isEnabled()) {
                continue;
            }

            if (! $modelClass = $fortress->findUserModelClass()) {
                continue;
            }

            if (is_subclass_of($modelClass, MustVerifyEmail::class)) {
                throw EmailVerificationConfigurationException::missingVerifyPageForNewUsers($fortress->getId(), $modelClass);
            }
        }
    }

    /**
     * The pages apply the mask as a template: one with no token, like the name of a tallkit preset, would erase all
     * that is typed on the Inertia pages.
     */
    protected function validateIdentifierMasks(): void
    {
        foreach ($this->fortresses as $fortress) {
            $identifier = $fortress->getIdentifierType();
            $mask = $identifier->field()['mask'] ?? null;

            if (filled($mask) && strpbrk($mask, '9a*') === false) {
                throw IdentifierConfigurationException::maskWithoutToken($fortress->getId(), $identifier::class, $mask);
            }
        }
    }

    protected function validateIdentifierColumns(): void
    {
        foreach ($this->fortresses as $fortress) {
            if (! $modelClass = $fortress->findUserModelClass()) {
                continue;
            }

            $identifier = $fortress->getIdentifierType();
            $model = new $modelClass;
            $connection = Schema::connection($model->getConnectionName());

            // Not migrated yet, or no database reachable from this command: there is nothing to check, and the command
            // must run.
            try {
                if (! $connection->hasTable($model->getTable())) {
                    continue;
                }
            } catch (Throwable) {
                continue;
            }

            if (! $connection->hasColumn($model->getTable(), $identifier->value)) {
                throw IdentifierConfigurationException::missingColumn($fortress->getId(), $modelClass, $identifier->value);
            }

            if ($identifier !== Identifier::Email
                && $fortress->sendsEmails()
                && ! $connection->hasColumn($model->getTable(), 'email')) {
                throw IdentifierConfigurationException::missingEmailColumn($fortress->getId(), $modelClass);
            }
        }
    }

    /**
     * `guardian:prune` runs one prunable per name: the same plugin in several fortresses is one, another class is not,
     * and neither is the same class configured another way, whose configuration would be lost.
     */
    protected function validatePrunables(): void
    {
        $first = [];

        foreach ($this->fortresses as $fortress) {
            foreach ($fortress->getPrunables() as $name => $prunable) {
                [$other, $otherPrunable] = $first[$name] ??= [$fortress, $prunable];

                if ($otherPrunable::class !== $prunable::class) {
                    throw PrunableConfigurationException::nameTaken($other->getId(), $fortress->getId(), $name);
                }

                if ($otherPrunable != $prunable) {
                    throw PrunableConfigurationException::configuredDifferently($other->getId(), $fortress->getId(), $name);
                }
            }
        }
    }

    /**
     * The layout and the Inertia controller of a page find its feature by the page key.
     */
    protected function validatePages(): void
    {
        foreach ($this->fortresses as $fortress) {
            $pages = [];

            foreach ($fortress->getFeatures() as $feature) {
                $page = $feature->getPage();

                if (isset($pages[$page])) {
                    throw FeatureConfigurationException::duplicatePage($fortress->getId(), $page, $pages[$page], $feature::class);
                }

                $pages[$page] = $feature::class;
            }
        }
    }

    protected function validateFrameworks(): void
    {
        foreach ($this->fortresses as $fortress) {
            // A page's default route action is the framework's component: resolving it fails here, not on
            // a request, when the framework's package is not installed.
            foreach ($fortress->getFeatures() as $feature) {
                $feature->getRouteAction();
            }

            $fortress->getFrameworkAdapter()->validateFortress($fortress);
        }
    }
}
