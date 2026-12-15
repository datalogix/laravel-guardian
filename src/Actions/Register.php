<?php

namespace Datalogix\Guardian\Actions;

use Closure;
use Datalogix\Guardian\Actions\Concerns\CreatesAuthenticatableUser;
use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Concerns\RemapsIdentifierField;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\EmailVerificationConfigurationException;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlowResult;
use Datalogix\Guardian\Support\Security\NewPasswordRules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

class Register
{
    use CreatesAuthenticatableUser;
    use HasRateLimiter;
    use RemapsIdentifierField;

    public function __construct(
        protected PostAuthenticationFlow $postAuthenticationFlow,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws RegistrationException When the identifier or e-mail is taken, the user is kept out, or a limit is reached.
     * @throws EmailVerificationConfigurationException When its model would send the e-mail but has no `notify()`.
     */
    public function __invoke(array $data = []): PostAuthenticationFlowResult
    {
        $fortress = Guardian::getCurrentOrDefaultFortress();
        $maxAttempts = $fortress->getRegisterFeature()->getMaxAttempts();
        $onLockout = fn (int $seconds): never => throw RegistrationException::rateLimited($seconds);

        // Each attempt tells whether an identifier or an e-mail is taken.
        return $this->throttlePerIdentifierAndIp(
            fn (): PostAuthenticationFlowResult => $this->throttlePerEmail(fn (): PostAuthenticationFlowResult => $this->register($fortress, $data), $onLockout, $data['email'] ?? null, $maxAttempts),
            $onLockout,
            $data['identifier'] ?? null,
            $maxAttempts,
        );
    }

    /**
     * The e-mail asked apart from the identifier is counted on its own too: otherwise a new identifier on each attempt
     * would try e-mail after e-mail up to the limit per IP.
     *
     * @param  Closure(): PostAuthenticationFlowResult  $callback
     * @param  Closure(int): never  $onLockout
     */
    protected function throttlePerEmail(Closure $callback, Closure $onLockout, mixed $email, int|false|null $maxAttempts): PostAuthenticationFlowResult
    {
        if (! static::asksEmail() || ! is_string($email) || blank($email)) {
            return $callback();
        }

        return $this->throttleAction($callback, $onLockout, 'email|'.Identifier::Email->normalize($email), $maxAttempts);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function register(Fortress $fortress, array $data): PostAuthenticationFlowResult
    {
        $modelClass = $fortress->getUserModelClass();
        $registrationFields = $fortress->getRegistrationFields();
        $fields = Arr::only((array) ($data['fields'] ?? []), array_keys($registrationFields));
        // Only the form's fields: a model with $guarded = [] would accept anything.
        $data = Arr::only($data, array_keys(static::rules()));
        $attributes = $this->remapIdentifierField(Arr::except($data, ['password_confirmation']), $fortress);

        // Here rather than in the rules: after the limits, so identifiers and e-mails cannot be tried in a row.
        if (($field = $this->takenField($fortress, $modelClass, $attributes)) !== null) {
            throw $this->alreadyTakenException($fortress, $field);
        }

        // Hashed here: the model may lack the "hashed" cast. Into the column the model keeps it in.
        $password = Arr::pull($attributes, 'password');

        if (is_string($password)) {
            $attributes[UserAttributes::passwordColumn($modelClass)] = Hash::make($password);
        }

        // Needed to log in again: kept whatever the $fillable of the model, as the form validated them.
        $credentialColumns = array_unique([$fortress->getIdentifierType()->value, Identifier::Email->value, UserAttributes::passwordColumn($modelClass)]);
        $guardianAttributes = Arr::only($attributes, $credentialColumns);
        $attributes = Arr::except($attributes, $credentialColumns);
        $savedByCallback = [];

        foreach ($fields as $name => $value) {
            if ($registrationFields[$name]['save'] === null) {
                // A field named like an attribute of the form, a credential column or another like `name`, never
                // overwrites what the form validated.
                if (! array_key_exists($name, $attributes)) {
                    $guardianAttributes[$name] ??= $value;
                }
            } else {
                $savedByCallback[$name] = $value;
            }
        }

        $user = $this->createAuthenticatableUser(
            $modelClass,
            $attributes,
            RegistrationException::cannotAccess(...),
            // Taken meanwhile: told like when it was taken before.
            fn (): RegistrationException => ($field = $this->takenField($fortress, $modelClass, $guardianAttributes)) !== null
                ? $this->alreadyTakenException($fortress, $field)
                : RegistrationException::unableToRegister(),
            RegistrationException::unableToRegister(...),
            guardianAttributes: $guardianAttributes,
            saved: function (Model $user) use ($fortress, $savedByCallback, $registrationFields): void {
                foreach ($savedByCallback as $name => $value) {
                    $registrationFields[$name]['save']($user, $value, $fortress);
                }
            },
        );

        $this->fireUserRegistered($user);

        return $this->postAuthenticationFlow->handle(new LoginAttempt($user, false, 'register'), fortress: $fortress);
    }

    /**
     * The form field whose value another account already has: the identifier, or the e-mail when the identifier is
     * another column.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function takenField(Fortress $fortress, string $modelClass, array $attributes): ?string
    {
        $columns = ['identifier' => $fortress->getIdentifierType()->value];

        if (static::asksEmail()) {
            $columns['email'] = Identifier::Email->value;
        }

        foreach ($columns as $field => $column) {
            $value = $attributes[$column] ?? null;

            if (filled($value) && UserAttributes::isTaken($modelClass, $column, $value)) {
                return $field;
            }
        }

        return null;
    }

    protected function alreadyTakenException(Fortress $fortress, string $field): RegistrationException
    {
        return RegistrationException::alreadyTaken($field, $field === 'identifier' ? $fortress->getIdentifierType()->label() : Identifier::Email->label());
    }

    /**
     * Whether the form asks for the e-mail apart from the identifier: unless users log in with the e-mail of the core.
     */
    public static function asksEmail(): bool
    {
        return Guardian::getIdentifierType() !== Identifier::Email;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        $identifier = Guardian::getIdentifierType();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'identifier' => $identifier->rules(),
            ...NewPasswordRules::forForm(),
        ];

        if (static::asksEmail()) {
            $rules += ['email' => ['required', 'string', 'email', 'max:255']];
        }

        return [...$rules, ...Guardian::getRegistrationFieldRules()];
    }
}
