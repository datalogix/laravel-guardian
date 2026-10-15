<?php

namespace Datalogix\Guardian;

use Closure;
use Datalogix\Guardian\Contracts\AccountEventType;
use Datalogix\Guardian\Contracts\Identifier;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Events\FortressBootCompleted;
use Datalogix\Guardian\Events\FortressBootFailed;
use Datalogix\Guardian\Events\FortressBootStarting;
use Datalogix\Guardian\Events\ServingGuardian;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\PageTranslations;
use Datalogix\Guardian\Support\AuthenticationFlowResult;
use Datalogix\Guardian\Support\EventTypes;
use Datalogix\Guardian\Support\Identifiers;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Traits\ForwardsCalls;
use Illuminate\Support\Traits\Macroable;
use Throwable;

/**
 * @mixin Fortress
 */
class GuardianManager
{
    use ForwardsCalls;
    use Macroable {
        __call as macroCall;
    }

    protected ?Fortress $currentFortress = null;

    protected ?string $currentDomain = null;

    protected bool $isCurrentFortressBooted = false;

    public function registerFortress(Fortress $fortress): void
    {
        app(FortressRegistry::class)->register($fortress);
    }

    public function getFortresses(): array
    {
        return app(FortressRegistry::class)->all();
    }

    public function getCurrentOrDefaultFortress(): Fortress
    {
        return $this->getCurrentFortress() ?? $this->getDefaultFortress();
    }

    public function getCurrentFortress(): ?Fortress
    {
        return $this->currentFortress;
    }

    public function getDefaultFortress(): Fortress
    {
        return app(FortressRegistry::class)->getDefault();
    }

    public function getFortress(?string $id = null, bool $isStrict = true): Fortress
    {
        return app(FortressRegistry::class)->get($id, $isStrict);
    }

    public function setCurrentFortress(?Fortress $fortress): void
    {
        $this->currentFortress = $fortress;
        $this->isCurrentFortressBooted = false;
    }

    public function resetCurrentFortress(): static
    {
        $this->currentFortress = null;
        $this->isCurrentFortressBooted = false;

        return $this;
    }

    public function resetCurrentDomain(): static
    {
        $this->currentDomain = null;

        return $this;
    }

    public function reset(): static
    {
        $this->resetCurrentFortress();
        $this->resetCurrentDomain();

        return $this;
    }

    public function setCurrentDomain(?string $domain): void
    {
        $this->currentDomain = $domain;
    }

    /**
     * Without a request (queue worker, command) there is no host: the given default is used.
     */
    public function getCurrentDomain(?string $default = null): ?string
    {
        if (filled($this->currentDomain)) {
            return $this->currentDomain;
        }

        if (app()->runningInConsole()) {
            return $default;
        }

        return request()->getHost();
    }

    public function bootCurrentFortress(): void
    {
        if ($this->isCurrentFortressBooted) {
            return;
        }

        $fortress = $this->getCurrentOrDefaultFortress();

        event(new FortressBootStarting($fortress));

        try {
            $fortress->boot();

            $this->isCurrentFortressBooted = true;
            event(new FortressBootCompleted($fortress));
        } catch (Throwable $e) {
            event(new FortressBootFailed($fortress, $e));
            throw $e;
        }
    }

    /**
     * @param  class-string<AccountEventType>  ...$enums
     */
    public function registerAccountEvents(string ...$enums): void
    {
        app(EventTypes::class)->addAccountEvents(...$enums);
    }

    /**
     * What users can sign in with, besides the `IdentifierKey` of Guardian: `identifierKey('cpf')` finds them by value.
     *
     * @param  class-string<Identifier>  ...$enums
     */
    public function registerIdentifiers(string ...$enums): void
    {
        app(Identifiers::class)->add(...$enums);
    }

    /**
     * How the account event of a sign-in tells the method of a plugin: `$describe` gets its details, like the `provider`.
     *
     * @param  Closure(array<string, mixed>): string  $describe
     */
    public function registerSignInMethod(string $method, Closure $describe): void
    {
        app(EventTypes::class)->addSignInMethod($method, $describe);
    }

    /**
     * The classes showing pages with a front-end, for the features of a plugin or in place of the bundled ones.
     *
     * @param  array<string, class-string>  $pages  Page name => Livewire component or Inertia page controller.
     */
    public function registerPages(Framework|string $framework, array $pages): void
    {
        $framework = $framework instanceof Framework ? $framework : Framework::from($framework);

        app(FrameworkResolver::class)->adapter($framework)->addPages($pages);
    }

    /**
     * The lines the Inertia pages of a plugin or of the application translate with t().
     *
     * @param  string|array<int, string>  $lines  A JSON file of lines, or the lines.
     */
    public function registerPageLines(string|array $lines): void
    {
        app(PageTranslations::class)->addLines($lines);
    }

    public function serving(Closure $callback): void
    {
        Event::listen(ServingGuardian::class, $callback);
    }

    public function respondToAuthenticationFlow(AuthenticationFlowResult $result, string $defaultResponseClass): mixed
    {
        if ($result->isAuthenticated()) {
            return app($defaultResponseClass);
        }

        return app($this->getAuthenticationStep($result->step)->response());
    }

    public function __call($method, $parameters)
    {
        if (static::hasMacro($method)) {
            return $this->macroCall($method, $parameters);
        }

        return $this->forwardCallTo(
            $this->getCurrentOrDefaultFortress(),
            $method,
            $parameters
        );
    }
}
