<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;
use Datalogix\Guardian\Tests\Fixtures\Users\DefaultFillableUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->identifierType(Identifier::Username)]);
});

test('the identifier is saved whatever the fillable attributes of the model', function () {
    config(['auth.providers.users.model' => DefaultFillableUser::class]);
    Auth::forgetGuards();

    app(Register::class)($this->registerPayload(['identifier' => 'newbie', 'email' => 'new@example.com']));

    expect(DefaultFillableUser::firstWhere('email', 'new@example.com')->username)->toBe('newbie');
});

test('the field that is taken is the one told', function (array $payload, string $field, string $label) {
    $this->createUser(['email' => 'first@example.com', 'username' => 'taken1']);

    try {
        app(Register::class)($this->registerPayload($payload));
        $this->fail('The registration went through.');
    } catch (RegistrationException $exception) {
        expect($exception->errors())->toBe(RegistrationException::alreadyTaken($field, __($label))->errors());
    }
})->with([
    'the identifier' => [['identifier' => 'taken1', 'email' => 'second@example.com'], 'identifier', 'Username'],
    'the email' => [['identifier' => 'free123', 'email' => 'first@example.com'], 'email', 'Email'],
]);

test('trying an e-mail under identifier after identifier counts against the limit of that e-mail', function () {
    $this->createUser(['email' => 'taken@example.com', 'username' => 'owner1']);

    for ($i = 0; $i < Guardian::getRegisterFeature()->getMaxAttempts(); $i++) {
        try {
            app(Register::class)($this->registerPayload(['identifier' => "free{$i}", 'email' => 'taken@example.com']));
        } catch (RegistrationException) {
        }
    }

    $this->expectRateLimited(RegistrationException::class);

    // Written another way, the e-mail is the same.
    app(Register::class)($this->registerPayload(['identifier' => 'another1', 'email' => ' Taken@Example.com ']));
});

test('another e-mail keeps its own limit', function () {
    $this->createUser(['email' => 'taken@example.com', 'username' => 'owner1']);

    for ($i = 0; $i < Guardian::getRegisterFeature()->getMaxAttempts(); $i++) {
        try {
            app(Register::class)($this->registerPayload(['identifier' => "free{$i}", 'email' => 'taken@example.com']));
        } catch (RegistrationException) {
        }
    }

    app(Register::class)($this->registerPayload(['identifier' => 'another1', 'email' => 'new@example.com']));

    expect(User::firstWhere('email', 'new@example.com'))->not->toBeNull();
});

test('an identifier taken meanwhile is told as such', function () {
    $this->createUser(['email' => 'other@example.com', 'username' => 'racer1']);

    // Taken after the check: only the unique index of the column sees it.
    $register = new class(app(PostAuthenticationFlow::class)) extends Register
    {
        protected bool $checked = false;

        protected function takenField(Fortress $fortress, string $modelClass, array $attributes): ?string
        {
            if (! $this->checked) {
                $this->checked = true;

                return null;
            }

            return parent::takenField($fortress, $modelClass, $attributes);
        }
    };

    try {
        $register($this->registerPayload(['identifier' => 'racer1', 'email' => 'racer@example.com']));
        $this->fail('The registration went through.');
    } catch (RegistrationException $exception) {
        expect($exception->errors())->toBe(RegistrationException::alreadyTaken('identifier', __('Username'))->errors());
    }
});

test('rules require a separate email field when the identifier is not email', function (array $payload) {
    $errors = Validator::make($this->registerPayload(['identifier' => 'newbie1', ...$payload]), Register::rules())->errors();

    expect($errors->has('email'))->toBeTrue();
    expect($errors->has('identifier'))->toBeFalse();
})->with([
    'missing' => [[]],
    'invalid' => [['email' => 'not-an-email']],
]);
