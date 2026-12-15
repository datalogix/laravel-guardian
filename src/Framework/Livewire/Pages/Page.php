<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Closure;
use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\AuthenticationStepNotPendingException;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Livewire\Layout;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Status;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

abstract class Page extends Component
{
    protected string $pageName;

    protected string $pageView;

    /**
     * @return View
     */
    public function render()
    {
        // Computed once per render, and shared by the view and the layout.
        $props = Guardian::getPageProps($this->getPageName());

        return view($this->getView(), [...$this->getViewData(), ...$props])
            ->layout($this->getLayout(), $this->getLayoutData($props));
    }

    protected function getView(): string
    {
        return $this->pageView ??= $this->adapter()->viewFor($this->getPageName(), Guardian::getCurrentOrDefaultFortress());
    }

    /**
     * The page of the feature it is the route action of, like a subclass given to `login(routeAction: ...)`, else the
     * page the adapter knows it by, else its class name in kebab case.
     */
    protected function getPageName(): string
    {
        return $this->pageName ??= $this->findFeaturePage() ?? $this->adapter()->findPageFor(static::class) ?? Str::of(static::class)
            ->afterLast('\\')
            ->kebab()
            ->toString();
    }

    protected function findFeaturePage(): ?string
    {
        foreach (Guardian::getCurrentOrDefaultFortress()->getFeatures() as $feature) {
            if ($feature->getRouteAction() === static::class) {
                return $feature->getPage();
            }
        }

        return null;
    }

    protected function adapter(): LivewireAdapter
    {
        return app(FrameworkResolver::class)->adapterOf(Framework::Livewire, LivewireAdapter::class);
    }

    protected function getLayout(): string
    {
        return Guardian::getLayoutForPage($this->getPageName(), Guardian::isAuthenticated()) ?? Layout::Simple->value;
    }

    /**
     * The title of the browser tab, before the name of the application.
     */
    protected function getTitle(): ?string
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $props  The page props of this render.
     * @return array<string, mixed>
     */
    protected function getLayoutData(array $props): array
    {
        return [
            'page' => $this->getPageName(),
            'title' => $this->getTitle(),
            ...$props,
        ];
    }

    /**
     * Livewire sends public properties back to the browser, so secrets are cleared after use, even when it throws.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    protected function forgettingSecrets(Closure $callback, string $property, string ...$properties): mixed
    {
        try {
            return $callback();
        } finally {
            $this->reset($property, ...$properties);
        }
    }

    /**
     * A Livewire hook: a step completed for a login no longer waiting on it sends the user back to log in, as the
     * exception would on a plain request.
     *
     * @param  Closure(): void  $stopPropagation
     */
    public function exception(Throwable $e, Closure $stopPropagation): void
    {
        if ($e instanceof AuthenticationStepNotPendingException) {
            $e->render();
            $stopPropagation();
        }
    }

    /**
     * For an error of an action the page has no field to show it under.
     */
    protected function flashFailure(ValidationException $exception): void
    {
        Status::flash(collect($exception->errors())->flatten()->first(), 'danger');
    }
}
