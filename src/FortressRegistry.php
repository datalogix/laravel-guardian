<?php

namespace Datalogix\Guardian;

use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Exceptions\EmailVerificationConfigurationException;
use Datalogix\Guardian\Exceptions\FortressIdException;
use Datalogix\Guardian\Exceptions\FortressRouteCollisionException;
use Datalogix\Guardian\Exceptions\IdentifierColumnConfigurationException;
use Datalogix\Guardian\Exceptions\MultipleDefaultFortressesException;
use Datalogix\Guardian\Exceptions\NoDefaultFortressSetException;
use Datalogix\Guardian\Exceptions\NoFortressRegisteredException;
use Datalogix\Guardian\Exceptions\UnsupportedAuthGuardException;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Datalogix\Guardian\Support\FrameworkVerificationListener;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class FortressRegistry
{
    protected array $fortresses = [];

    protected ?Fortress $defaultFortress = null;

    /**
     * @var array<string, string> "METHOD domain/uri" => fortress id
     */
    protected array $claimedRoutes = [];

    /**
     * Laravel silently keeps the last of two identical routes, so a collision must fail here.
     */
    public function claimRoutes(Fortress $fortress): void
    {
        $marker = SetUpFortress::class.':'.$fortress->getId();

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! in_array($marker, (array) $route->getAction('middleware'), true)) {
                continue;
            }

            foreach ($route->methods() as $method) {
                $key = "{$method} {$route->getDomain()}/".ltrim($route->uri(), '/');
                $owner = $this->claimedRoutes[$key] ?? $fortress->getId();

                if ($owner !== $fortress->getId()) {
                    throw FortressRouteCollisionException::make($key, $owner, $fortress->getId());
                }

                $this->claimedRoutes[$key] = $owner;
            }
        }
    }

    public function register(Fortress $fortress): void
    {
        if (isset($this->fortresses[$fortress->getId()])) {
            throw FortressIdException::duplicateInRegistry($fortress->getId());
        }

        $this->fortresses[$fortress->getId()] = $fortress;

        $fortress->register();

        if (! $fortress->isDefault()) {
            return;
        }

        $this->resetDefaultFortress();

        // 'guardian' is scoped: each request and job builds a new manager, which starts on the default,
        // so getCurrentFortress() is not null outside the fortresses' routes either.
        if (app()->resolved('guardian')) {
            app('guardian')->setCurrentFortress($fortress);
        }

        app()->resolving('guardian', fn (GuardianManager $manager) => $manager->setCurrentFortress($fortress));
    }

    public function resetDefaultFortress(): void
    {
        $this->defaultFortress = null;
    }

    public function reset(): void
    {
        $this->fortresses = [];
        $this->resetDefaultFortress();
    }

    public function getDefault(): Fortress
    {
        return $this->defaultFortress ??= Arr::first(
            $this->all(),
            fn (Fortress $fortress): bool => $fortress->isDefault(),
            fn () => throw NoDefaultFortressSetException::make(),
        );
    }

    /**
     * The default without an id. An id nobody registered fails: a mistyped one must not act on the default.
     */
    public function get(?string $id = null, bool $isStrict = true): Fortress
    {
        if ($id === null) {
            return $this->getDefault();
        }

        return $this->find($id, $isStrict) ?? throw FortressIdException::unknown($id);
    }

    protected function find(string $id, bool $isStrict = true): ?Fortress
    {
        if ($isStrict) {
            return $this->fortresses[$id] ?? null;
        }

        $normalize = fn (string $fortressId): string => Str::of($fortressId)->lower()->replace(['-', '_'], '')->toString();
        $normalized = [];

        foreach ($this->all() as $key => $fortress) {
            $normalized[$normalize($key)] = $fortress;
        }

        return $normalized[$normalize($id)] ?? null;
    }

    public function all(): array
    {
        return $this->fortresses;
    }

    public function validate(): void
    {
        if (count($this->fortresses) === 0) {
            throw NoFortressRegisteredException::make();
        }

        $defaults = array_filter(
            $this->all(),
            fn ($fortress) => $fortress->isDefault()
        );

        if (count($defaults) === 0) {
            throw NoDefaultFortressSetException::make();
        }

        if (count($defaults) > 1) {
            throw MultipleDefaultFortressesException::make();
        }

        $this->validateFrameworkConfiguration();
        $this->validateEmailVerificationConfiguration();
        $this->validateVerificationOfNewUsers();

        foreach ($this->all() as $fortress) {
            $fortress->validatePlugins();
        }

        if ($this->shouldValidateSchema()) {
            $this->validateIdentifierColumnConfiguration();
        }
    }

    /**
     * Not on web requests, where it would query the schema every time.
     */
    protected function shouldValidateSchema(): bool
    {
        return app()->runningInConsole();
    }

    protected function validateEmailVerificationConfiguration(): void
    {
        foreach ($this->all() as $fortress) {
            if (! $fortress->isEmailVerificationRequired()) {
                continue;
            }

            if (! $fortress->getEmailVerificationPromptFeature()->hasFeature()) {
                throw EmailVerificationConfigurationException::missingPromptRoute($fortress->getId());
            }

            if (! $fortress->getEmailVerificationVerifyFeature()->hasFeature()) {
                throw EmailVerificationConfigurationException::missingVerifyRoute($fortress->getId());
            }
        }
    }

    protected function validateVerificationOfNewUsers(): void
    {
        if (! FrameworkVerificationListener::isRegistered()) {
            return;
        }

        foreach ($this->all() as $fortress) {
            if (! $fortress->createsUsers() || $fortress->getEmailVerificationVerifyFeature()->hasFeature()) {
                continue;
            }

            try {
                $modelClass = $fortress->authModelClass();
            } catch (UnsupportedAuthGuardException) {
                continue;
            }

            if (is_subclass_of($modelClass, MustVerifyEmail::class)) {
                throw EmailVerificationConfigurationException::missingVerifyRouteForNewUsers($fortress->getId(), $modelClass);
            }
        }
    }

    protected function validateIdentifierColumnConfiguration(): void
    {
        foreach ($this->all() as $fortress) {
            try {
                $modelClass = $fortress->authModelClass();
            } catch (UnsupportedAuthGuardException) {
                continue;
            }

            $identifierKey = $fortress->getIdentifierKey();
            $model = new $modelClass;
            $connection = Schema::connection($model->getConnectionName());

            try {
                if (! $connection->hasTable($model->getTable())) {
                    continue;
                }
            } catch (Throwable) {
                continue;
            }

            if (! $connection->hasColumn($model->getTable(), $identifierKey->value)) {
                throw IdentifierColumnConfigurationException::missingColumn($fortress->getId(), $modelClass, $identifierKey->value);
            }

            if ($identifierKey !== IdentifierKey::Email
                && $fortress->sendsEmails()
                && ! $connection->hasColumn($model->getTable(), 'email')) {
                throw IdentifierColumnConfigurationException::missingEmailColumn($fortress->getId(), $modelClass);
            }
        }
    }

    protected function validateFrameworkConfiguration(): void
    {
        foreach ($this->all() as $fortress) {
            // A page's default route action is the framework's component: resolving it fails here, not on
            // a request, when the framework's package is not installed.
            foreach ($fortress->getFeatures() as $feature) {
                $feature->getRouteAction();
            }

            $fortress->getFrameworkAdapter()->validateFortress($fortress);
        }
    }
}
