<?php

namespace Datalogix\Guardian;

use Illuminate\Support\Traits\Macroable;

class Fortress
{
    use Concerns\HasAccountEvents;
    use Concerns\HasAuthenticationSteps;
    use Concerns\HasDatabaseTransactions;
    use Concerns\HasDefault;
    use Concerns\HasEmailVerification;
    use Concerns\HasFeatures;
    use Concerns\HasFramework;
    use Concerns\HasGuard;
    use Concerns\HasId;
    use Concerns\HasIdentifier;
    use Concerns\HasLayouts;
    use Concerns\HasLifecycleHooks;
    use Concerns\HasLogin;
    use Concerns\HasLogout;
    use Concerns\HasMiddleware;
    use Concerns\HasMigrations;
    use Concerns\HasModes;
    use Concerns\HasPageProps;
    use Concerns\HasPasswordConfirmation;
    use Concerns\HasPasswordHooks;
    use Concerns\HasPasswordReset;
    use Concerns\HasPasswordUpdate;
    use Concerns\HasPlugins;
    use Concerns\HasPrunables;
    use Concerns\HasRoutes;
    use Concerns\HasSessionChecks;
    use Concerns\HasSessionFingerprints;
    use Concerns\HasSignedInPages;
    use Concerns\HasSignedInRequirements;
    use Concerns\HasSignUp;
    use Concerns\HasSlots;
    use Concerns\HasUserNeeds;
    use Concerns\HasUsers;
    use Macroable;

    public static function make(): static
    {
        return app(static::class);
    }
}
