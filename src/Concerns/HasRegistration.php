<?php

namespace Datalogix\Guardian\Concerns;

use BackedEnum;
use Closure;
use Datalogix\Guardian\Exceptions\RegistrationConfigurationException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Features\RegisterFeature;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * @phpstan-import-type FeatureResponse from Feature
 */
trait HasRegistration
{
    /**
     * @var array<string, array{rules: array<int, mixed>|string|Closure, save: ?Closure}>
     */
    protected array $registrationFields = [];

    protected function initializeHasRegistration(): void
    {
        $this->createsUsersWhen('registration', fn () => $this->getRegisterFeature()->isEnabled());
        $this->sendsEmailsWhen('registration', fn () => $this->getRegisterFeature()->isEnabled());
    }

    public function getRegisterFeature(): RegisterFeature
    {
        return $this->getFeature(RegisterFeature::class);
    }

    /**
     * @param  string|Closure|array<int, string>|false|null  $routeAction
     * @param  FeatureResponse  $response
     * @param  list<string>|null  $aliases
     */
    public function registration(
        string|Closure|array|false|null $routeAction = null,
        ?string $routeSlug = null,
        ?string $routeName = null,
        string|Closure|null $response = null,
        int|false|null $maxAttempts = null,
        BackedEnum|string|null $layout = null,
        ?array $aliases = null,
    ): static {
        $this->getRegisterFeature()->configure(
            $routeAction,
            $routeSlug,
            $routeName,
            $response,
            $maxAttempts,
            $layout,
            $aliases,
        );

        return $this;
    }

    /**
     * A field of the application or of a plugin on the registration form, sent as `fields.{name}`, its input in the
     * `register.fields` slot. Its value is saved as an attribute of the user, or by `save`, once the user is created,
     * in the same transaction. A field of the same name is replaced.
     *
     * @param  array<int, mixed>|string|(Closure(static): (array<int, mixed>|string))  $rules  Like `'required|string'`.
     * @param  (Closure(Model, mixed, static): mixed)|null  $save
     *
     * @throws RegistrationConfigurationException When the name is empty or has `.` or `*`.
     */
    public function registrationField(string $name, array|string|Closure $rules, ?Closure $save = null): static
    {
        if ($name === '' || strpbrk($name, '.*') !== false) {
            throw RegistrationConfigurationException::invalidFieldName($this->idForMessages(), $name);
        }

        $this->registrationFields[$name] = ['rules' => $rules, 'save' => $save];

        return $this;
    }

    public function withoutRegistrationField(string $name): static
    {
        unset($this->registrationFields[$name]);

        return $this;
    }

    /**
     * @return array<string, array{rules: array<int, mixed>|string|Closure, save: ?Closure}>
     */
    public function getRegistrationFields(): array
    {
        return $this->registrationFields;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function getRegistrationFieldRules(): array
    {
        $rules = [];

        foreach ($this->registrationFields as $name => $field) {
            $fieldRules = value($field['rules'], $this);

            $rules["fields.{$name}"] = is_string($fieldRules) ? explode('|', $fieldRules) : Arr::wrap($fieldRules);
        }

        return $rules;
    }

    public function getRegisterUrl(): ?string
    {
        return $this->getRegisterFeature()->getUrl();
    }
}
