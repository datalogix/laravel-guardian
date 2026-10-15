<?php

namespace Datalogix\Guardian\Actions;

use Datalogix\Guardian\Actions\Concerns\CreatesAuthenticatableUser;
use Datalogix\Guardian\Actions\Concerns\HasModelColumns;
use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Actions\Concerns\RemapsLoginField;
use Datalogix\Guardian\Actions\Contracts\HasValidationRules;
use Datalogix\Guardian\Enums\IdentifierKey;
use Datalogix\Guardian\Exceptions\SignUpException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\AuthenticationFlowResult;
use Datalogix\Guardian\Support\NewPasswordRules;
use Datalogix\Guardian\Support\PostAuthenticationFlow;
use Datalogix\Guardian\Support\UserAttributes;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

class SignUp implements HasValidationRules
{
    use CreatesAuthenticatableUser;
    use HasModelColumns;
    use HasRateLimiter;
    use RemapsLoginField;

    public function __construct(
        protected PostAuthenticationFlow $postAuthenticationFlow,
    ) {}

    public function __invoke(array $data = [], bool $remember = false): AuthenticationFlowResult
    {
        $maxAttempts = Guardian::getSignUpFeature()->getMaxAttempts();
        $onLockout = fn (int $seconds) => throw SignUpException::rateLimited($seconds);

        // Per IP on each login, and per IP whatever the login: each attempt tells whether a login or an address is taken.
        return $this->throttleAction(
            fn () => $this->throttleAction(
                fn () => $this->signUp($data, $remember),
                $onLockout,
                (string) Guardian::getIdentifierKey()->normalize($data['login'] ?? ''),
                $maxAttempts,
            ),
            $onLockout,
            maxAttempts: $this->ipMaxAttempts($maxAttempts),
        );
    }

    protected function signUp(array $data, bool $remember): AuthenticationFlowResult
    {
        $modelClass = Guardian::authModelClass();
        // Only the form's fields: a model with $guarded = [] would accept anything.
        $data = Arr::only($data, array_keys(static::rules()));
        $attributes = $this->remapLoginField(Arr::except($data, ['password_confirmation', 'terms']));

        // Here rather than in the rules: after the limits, so logins and addresses cannot be tried one after another.
        if (($field = $this->takenField($modelClass, $attributes)) !== null) {
            throw $this->alreadyTaken($field);
        }

        // Hashed here: the model may lack the "hashed" cast. Into the column the model keeps it in.
        $password = Arr::pull($attributes, 'password');

        if (is_string($password)) {
            $attributes[UserAttributes::passwordColumn($modelClass)] = Hash::make($password);
        }

        $guardianAttributes = [];

        if (Guardian::getSignUpTermsUrl() !== null && $this->hasModelColumn($modelClass, 'terms_accepted_at')) {
            $guardianAttributes['terms_accepted_at'] = now();
        }

        $user = $this->createAuthenticatableUser(
            $modelClass,
            $attributes,
            SignUpException::cannotAccess(...),
            // Taken meanwhile: told like when it was taken before.
            fn () => ($field = $this->takenField($modelClass, $attributes)) !== null
                ? $this->alreadyTaken($field)
                : SignUpException::unableToRegister(),
            SignUpException::unableToRegister(...),
            guardianAttributes: $guardianAttributes,
        );

        $this->fireUserRegistered($user);

        return $this->postAuthenticationFlow->handle($user, $remember, 'sign_up');
    }

    /**
     * The form field whose value another account already has: the login, or the e-mail when the login is another column.
     */
    protected function takenField(string $modelClass, array $attributes): ?string
    {
        $identifierKey = Guardian::getIdentifierKey();
        $columns = ['login' => $identifierKey->value];

        if ($identifierKey !== IdentifierKey::Email) {
            $columns['email'] = IdentifierKey::Email->value;
        }

        foreach ($columns as $field => $column) {
            $value = $attributes[$column] ?? null;

            if (filled($value) && $modelClass::query()->where($column, $value)->exists()) {
                return $field;
            }
        }

        return null;
    }

    protected function alreadyTaken(string $field): SignUpException
    {
        return SignUpException::alreadyTaken($field, $field === 'login' ? Guardian::getIdentifierKey()->label() : IdentifierKey::Email->label());
    }

    public static function rules(): array
    {
        $identifierKey = Guardian::getIdentifierKey();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'login' => $identifierKey->rules(),
            ...NewPasswordRules::get(),
        ];

        if (Guardian::getSignUpTermsUrl() !== null) {
            $rules['terms'] = ['required', 'accepted'];
        }

        if ($identifierKey !== IdentifierKey::Email) {
            $rules += ['email' => ['required', 'string', 'email', 'max:255']];
        }

        return $rules;
    }
}
