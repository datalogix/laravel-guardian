<?php

namespace Datalogix\Guardian\Framework\Inertia\Controllers;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Framework\Inertia\PageTranslations;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\OnceProp;
use Inertia\Response;

abstract class PageController
{
    abstract protected static function page(): string;

    /**
     * name => [method, URI suffix, controller method, route constraints]
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3?: array<string, string>}>
     */
    public static function endpoints(): array
    {
        return [
            'submit' => ['post', '', 'submit'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function props(Request $request): array
    {
        return [];
    }

    /**
     * The `identifierField` prop of a page asking for the identifier: its key and how to show it.
     *
     * @return array<string, mixed>
     */
    protected function identifierField(): array
    {
        $identifier = Guardian::getIdentifierType();

        // Null attributes are left out, so the page keeps its defaults, like no placeholder.
        return array_filter(['key' => $identifier->value, 'label' => $identifier->label(), ...$identifier->field()], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return mixed
     */
    public function __invoke(Request $request)
    {
        return $this->render($request);
    }

    /**
     * @return Response
     */
    protected function render(Request $request)
    {
        return Inertia::render($this->adapter()->componentFor(static::page(), Guardian::getCurrentOrDefaultFortress()), [
            'status' => session('status'),
            'statusType' => session('status_type'),
            'endpoints' => $this->endpointUrls(),
            'translations' => $this->translations(),
            'slots' => Guardian::getInertiaSlots(static::page()),
            'guardianPage' => static::page(),
            ...$this->props($request),
            // Last: a plugin or the application may replace any of them.
            ...Guardian::getPageProps(static::page()),
        ]);
    }

    protected function adapter(): InertiaAdapter
    {
        return app(FrameworkResolver::class)->adapterOf(Framework::Inertia, InertiaAdapter::class);
    }

    protected function translations(): mixed
    {
        $pageTranslations = app(PageTranslations::class);
        $translations = fn () => $pageTranslations->all();

        // Inertia sends a once-prop only when its key is new to the browser: the locale and the version of the lines
        // make a change of language or a deploy send them again. Early 2.x releases have no once-props: every visit
        // gets them.
        if (! $this->supportsOnceProps()) {
            return $translations();
        }

        $locale = app()->getLocale();

        return Inertia::once($translations)->as("guardian.translations.{$locale}.{$pageTranslations->version($locale)}");
    }

    protected function supportsOnceProps(): bool
    {
        return class_exists(OnceProp::class);
    }

    protected function feature(): Feature
    {
        return Guardian::findFeatureByPage(static::page());
    }

    /**
     * @return array<string, string>
     */
    protected function endpointUrls(): array
    {
        $feature = $this->feature();
        $urls = [];

        foreach (static::endpoints() as $name => [, $uri]) {
            // A URI with route parameters has no URL until the page fills them in: the page builds it itself.
            if (! str_contains($uri, '{')) {
                $urls[$name] = $feature->getEndpointUrl($name);
            }
        }

        return $urls;
    }

    /**
     * A response that returns nothing means "stay on the page".
     *
     * @return mixed
     */
    protected function respond(mixed $response, Request $request)
    {
        if ($response instanceof Responsable) {
            $response = $response->toResponse($request);
        }

        return InertiaAdapter::adaptRedirect($response ?? back(), $request);
    }
}
