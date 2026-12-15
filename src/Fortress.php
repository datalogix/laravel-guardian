<?php

namespace Datalogix\Guardian;

use Datalogix\Guardian\Concerns\HasAccountEvents;
use Datalogix\Guardian\Concerns\HasAuthenticatedPages;
use Datalogix\Guardian\Concerns\HasAuthenticatedRequirements;
use Datalogix\Guardian\Concerns\HasAuthenticationSteps;
use Datalogix\Guardian\Concerns\HasDatabaseTransactions;
use Datalogix\Guardian\Concerns\HasDefault;
use Datalogix\Guardian\Concerns\HasEmailVerification;
use Datalogix\Guardian\Concerns\HasFeatures;
use Datalogix\Guardian\Concerns\HasFramework;
use Datalogix\Guardian\Concerns\HasGuard;
use Datalogix\Guardian\Concerns\HasId;
use Datalogix\Guardian\Concerns\HasIdentifier;
use Datalogix\Guardian\Concerns\HasLayouts;
use Datalogix\Guardian\Concerns\HasLogin;
use Datalogix\Guardian\Concerns\HasLoginHooks;
use Datalogix\Guardian\Concerns\HasLoginMethods;
use Datalogix\Guardian\Concerns\HasLogout;
use Datalogix\Guardian\Concerns\HasMiddleware;
use Datalogix\Guardian\Concerns\HasMigrations;
use Datalogix\Guardian\Concerns\HasPageProps;
use Datalogix\Guardian\Concerns\HasPasswordConfirmation;
use Datalogix\Guardian\Concerns\HasPasswordHooks;
use Datalogix\Guardian\Concerns\HasPasswordReset;
use Datalogix\Guardian\Concerns\HasPlugins;
use Datalogix\Guardian\Concerns\HasPresets;
use Datalogix\Guardian\Concerns\HasPrunables;
use Datalogix\Guardian\Concerns\HasRegistration;
use Datalogix\Guardian\Concerns\HasRoutes;
use Datalogix\Guardian\Concerns\HasSessions;
use Datalogix\Guardian\Concerns\HasSlots;
use Datalogix\Guardian\Concerns\HasUrls;
use Datalogix\Guardian\Concerns\HasUserEffects;
use Datalogix\Guardian\Concerns\HasUsers;
use Illuminate\Support\Traits\Macroable;

class Fortress
{
    use HasAccountEvents;
    use HasAuthenticatedPages;
    use HasAuthenticatedRequirements;
    use HasAuthenticationSteps;
    use HasDatabaseTransactions;
    use HasDefault;
    use HasEmailVerification;
    use HasFeatures;
    use HasFramework;
    use HasGuard;
    use HasId;
    use HasIdentifier;
    use HasLayouts;
    use HasLogin;
    use HasLoginHooks;
    use HasLoginMethods;
    use HasLogout;
    use HasMiddleware;
    use HasMigrations;
    use HasPageProps;
    use HasPasswordConfirmation;
    use HasPasswordHooks;
    use HasPasswordReset;
    use HasPlugins;
    use HasPresets;
    use HasPrunables;
    use HasRegistration;
    use HasRoutes;
    use HasSessions;
    use HasSlots;
    use HasUrls;
    use HasUserEffects;
    use HasUsers;
    use Macroable;

    /**
     * Each concern sets up what it owns, like a feature telling the others it sends e-mails: `initialize{Trait}()`.
     */
    public function __construct()
    {
        foreach (class_uses_recursive($this) as $trait) {
            if (method_exists($this, $method = 'initialize'.class_basename($trait))) {
                $this->{$method}();
            }
        }
    }

    public static function make(): static
    {
        return app(static::class);
    }
}
