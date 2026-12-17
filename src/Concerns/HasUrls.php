<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Guardian;
use DateInterval;
use DateTimeInterface;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Arr;

/**
 * Where the fortress lives: its path and domains, the names of its routes and its URLs.
 */
trait HasUrls
{
    protected string|Closure|null $homeUrl = null;

    /**
     * @var list<string>
     */
    protected array $domains = [];

    protected ?string $path = null;

    /**
     * Kept without the slashes at its ends, like `admin` for `/admin/`; `null` keeps the one set before.
     */
    public function path(?string $path): static
    {
        $this->path = $path === null ? $this->path : trim($path, '/');

        return $this;
    }

    /**
     * Replaces the domains set before; `null` or `''` keeps them.
     */
    public function domain(?string $domain): static
    {
        if (filled($domain)) {
            $this->domains([$domain]);
        }

        return $this;
    }

    /**
     * @param  list<string>  $domains
     */
    public function domains(array $domains): static
    {
        // Hosts are matched without case, and the host of a request comes in lowercase.
        $this->domains = array_map(fn (mixed $domain): string => strtolower((string) $domain), $domains);

        return $this;
    }

    /**
     * Without one, or with a closure returning `null`, `getHomeUrl()` is `getUrl()`.
     *
     * @param  string|(Closure(static): ?string)|null  $url  `null` keeps the one set before.
     */
    public function homeUrl(string|Closure|null $url): static
    {
        $this->homeUrl = $url ?? $this->homeUrl;

        return $this;
    }

    public function withoutHomeUrl(): static
    {
        $this->homeUrl = null;

        return $this;
    }

    public function route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return route($this->generateRouteName($name), $parameters, $absolute);
    }

    /**
     * A signed link to a route of the fortress (`$name` without its prefixes, as for `route()`) to send by e-mail.
     * Without `domain()`, it is built on `app.url`, not on the host of the request, which a forged `Host` header would
     * choose: the e-mail would carry the token to that host. With domains, on the one its links point to.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function signedRoute(string $name, array $parameters = [], DateTimeInterface|DateInterval|int|null $expiration = null): string
    {
        return $this->emailUrlGenerator()->signedRoute($this->generateRouteName($name), $parameters, $expiration);
    }

    /**
     * The link to a route of the fortress (`$name` without its prefixes, as for `route()`) to send by e-mail, on the
     * same root as `signedRoute()`: `app.url` without `domain()`, else the domain its links point to.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function emailRoute(string $name, array $parameters = []): string
    {
        return $this->emailUrlGenerator()->route($this->generateRouteName($name), $parameters);
    }

    protected function emailUrlGenerator(): UrlGenerator
    {
        $generator = app(UrlGenerator::class);
        $root = config('app.url');

        if ($this->domains !== [] || ! is_string($root) || blank($root)) {
            return $generator;
        }

        // A copy, so the other links of the request keep its host. Setting its request again gives it a route
        // generator of its own: the one it shares would build on the root of the original.
        $generator = clone $generator;
        $generator->setRequest($generator->getRequest());
        $generator->forceRootUrl($root);

        if (is_string($scheme = parse_url($root, PHP_URL_SCHEME))) {
            $generator->forceScheme($scheme);
        }

        return $generator;
    }

    /**
     * `$name` with the prefixes of the fortress: `guardian.{id}.` unless it is the default, then `{domain}.` with
     * several domains (without `$domain`, the one of the routes being registered, else of the request, else the first).
     */
    public function generateRouteName(string $name = '', ?string $domain = null): string
    {
        $domain = $this->resolveDomainForRouteName($domain);

        if ($this->isDefault()) {
            return "{$domain}{$name}";
        }

        return "guardian.{$this->getId()}.{$domain}{$name}";
    }

    protected function resolveDomainForRouteName(?string $domain): string
    {
        if (count($this->domains) <= 1) {
            return '';
        }

        return (filled($domain) ? $domain : $this->resolveDomain()).'.';
    }

    /**
     * The domain the links point to: the one of the routes being registered, else the one of the request, else the
     * first one.
     */
    protected function resolveDomain(): ?string
    {
        if ($this->domains === []) {
            return null;
        }

        if (filled($domain = $this->findRouteGroupDomain())) {
            return $domain;
        }

        $resolvedDomain = Guardian::getCurrentDomain(Arr::first($this->domains));

        // From another host, like an admin's e-mailing a customer, the routes of the first domain.
        return in_array($resolvedDomain, $this->domains, true) ? $resolvedDomain : Arr::first($this->domains);
    }

    /**
     * While the routes of one domain are registered, the route names they point to, such as the confirm-password page
     * that `getPasswordConfirmationMiddleware()` gives Laravel's `password.confirm`, are of that domain: under
     * `route:cache` or Octane there is no request, and on a request the host may be another of the domains.
     */
    protected function findRouteGroupDomain(): ?string
    {
        $router = app('router');

        if (! $router->hasGroupStack()) {
            return null;
        }

        $domain = Arr::last($router->getGroupStack())['domain'] ?? null;

        return in_array($domain, $this->domains, true) ? $domain : null;
    }

    public function getHomeUrl(): string
    {
        return value($this->homeUrl, $this) ?? $this->getUrl();
    }

    /**
     * @return list<string>
     */
    public function getDomains(): array
    {
        return $this->domains;
    }

    public function getPath(): string
    {
        return $this->path ?? '';
    }

    /**
     * For a guest, the login URL when there is one; else the path of the fortress, on the domain its links point to.
     */
    public function getUrl(): string
    {
        if (! $this->isAuthenticated() && ($loginUrl = $this->getLoginUrl())) {
            return $loginUrl;
        }

        return $this->buildPathUrl(app(UrlGenerator::class));
    }

    /**
     * The URL of the fortress to send by e-mail, on the same root as `signedRoute()`: the login page when it has one,
     * else its path. Whoever is logged in to the request is not the one reading the e-mail.
     */
    public function getEmailUrl(): string
    {
        return $this->getLoginFeature()->getEmailUrl() ?? $this->buildPathUrl($this->emailUrlGenerator());
    }

    protected function buildPathUrl(UrlGenerator $generator): string
    {
        $domain = $this->resolveDomain();

        if ($domain === null) {
            return $generator->to($this->getPath());
        }

        return rtrim($generator->formatScheme().$this->withRequestPort($domain).'/'.$this->getPath(), '/');
    }

    /**
     * Like Laravel's links to a route with a domain.
     */
    protected function withRequestPort(string $domain): string
    {
        $isSecure = request()->isSecure();
        $port = (int) request()->getPort();

        return ($isSecure && $port === 443) || (! $isSecure && $port === 80) ? $domain : "{$domain}:{$port}";
    }
}
