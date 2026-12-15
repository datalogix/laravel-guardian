<?php

namespace Datalogix\Guardian\Concerns;

use Closure;
use Datalogix\Guardian\Exceptions\AuthenticatedRequirementConfigurationException;
use Datalogix\Guardian\Features\ConfirmPasswordFeature;
use Datalogix\Guardian\Features\EmailVerificationPromptFeature;
use Datalogix\Guardian\Features\LogoutFeature;
use Datalogix\Guardian\Features\VerifyEmailFeature;
use Datalogix\Guardian\Http\Middleware\EnsureAuthenticatedRequirements;
use Datalogix\Guardian\Support\Registries\OrderedItems;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use LogicException;

/**
 * What a user must do right after logging in or registering, before reaching the page they wanted.
 */
trait HasAuthenticatedRequirements
{
    /**
     * In the order they are checked: the first one unmet sends the user to its page.
     *
     * @var OrderedItems<array{when: Closure, url: Closure}>
     */
    protected OrderedItems $authenticatedRequirements;

    protected function initializeHasAuthenticatedRequirements(): void
    {
        $this->authenticatedRequirements = new OrderedItems(
            $this->coreAuthenticatedRequirements(),
            fn (string $name, string $position): AuthenticatedRequirementConfigurationException => AuthenticatedRequirementConfigurationException::unknownPosition($this->idForMessages(), $name, $position),
        );
    }

    /**
     * @return array<string, array{when: Closure, url: Closure}>
     */
    protected function coreAuthenticatedRequirements(): array
    {
        return [
            'email-verification' => [
                'when' => fn (?Authenticatable $user): bool => $this->isEmailVerificationRequired()
                    && $user instanceof Authenticatable && ! $this->hasVerifiedEmail($user),
                // Validating the fortresses makes sure a required verification has its prompt.
                'url' => fn () => $this->getEmailVerificationPromptUrl(),
            ],
        ];
    }

    /**
     * `when` gets the user and the fortress, and is true while the user still has to meet it: checked on every
     * logged-in request, it should be cheap. `url` gets the fortress and gives the page meeting it; `null`, like while
     * that page is off, skips the requirement rather than keep everyone out.
     * A requirement of the same name is replaced where it is, unless `before` or `after` moves it.
     *
     * @param  Closure(?Authenticatable, static): bool  $when
     * @param  Closure(static): ?string  $url
     *
     * @throws AuthenticatedRequirementConfigurationException When placed next to a requirement the fortress never had.
     * @throws LogicException When given both `$before` and `$after`, or placed next to itself.
     */
    public function authenticatedRequirement(string $name, Closure $when, Closure $url, ?string $before = null, ?string $after = null): static
    {
        $this->authenticatedRequirements->place($name, ['when' => $when, 'url' => $url], $before, $after);

        return $this;
    }

    public function withoutAuthenticatedRequirement(string $name): static
    {
        $this->authenticatedRequirements->remove($name);

        return $this;
    }

    /**
     * @return array<string, array{when: Closure, url: Closure}>
     */
    public function getAuthenticatedRequirements(): array
    {
        return $this->authenticatedRequirements->all();
    }

    /**
     * The first requirement the user has not met, with the page meeting it. One without a page, like that of a plugin
     * turned off, is skipped: it keeps nobody out. Those of `$allowing` are skipped too, on a page that lets them in.
     *
     * @param  list<string>  $allowing
     * @return array{name: string, url: string}|null
     */
    public function findUnmetAuthenticatedRequirement(?Authenticatable $user, array $allowing = []): ?array
    {
        foreach ($this->getAuthenticatedRequirements() as $name => $requirement) {
            if (in_array($name, $allowing, true) || ! (bool) $requirement['when']($user, $this)) {
                continue;
            }

            $url = $requirement['url']($this);

            if (filled($url)) {
                return ['name' => $name, 'url' => $url];
            }
        }

        return null;
    }

    /**
     * For the application's own logged-in routes, after `auth`: the requirements send the user to their pages there
     * too. `$allowing` names requirements the route lets in, like a page to change an e-mail that cannot be verified.
     *
     * @param  list<string>  $allowing
     */
    public function getAuthenticatedRequirementsMiddleware(array $allowing = []): string
    {
        return EnsureAuthenticatedRequirements::class.':'.implode(',', [$this->getId(), ...$allowing]);
    }

    /**
     * The exempt pages: those a requirement's page may need, like confirming the password, or that meet one,
     * like the e-mail verification link, and logging out, so a user who cannot meet one can still leave. The logged-in
     * requirements let them through.
     */
    public function isRequirementExemptRoute(?Route $route): bool
    {
        if (! $route instanceof Route) {
            return false;
        }

        foreach ([ConfirmPasswordFeature::class, EmailVerificationPromptFeature::class, VerifyEmailFeature::class, LogoutFeature::class] as $feature) {
            $feature = $this->getFeature($feature);

            if (! $feature->isEnabled()) {
                continue;
            }

            $name = $this->generateRouteName($feature->getRouteName());

            // With the endpoints its page posts to, named after it.
            if ($route->named($name, $name.'.*')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Like `isRequirementExemptRoute()`, for a URL kept for later, like the intended one.
     */
    public function isRequirementExemptUrl(string $url): bool
    {
        return $this->isRequirementExemptRoute(rescue(fn () => app('router')->getRoutes()->match(Request::create($url)), report: false));
    }
}
