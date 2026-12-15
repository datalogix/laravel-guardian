<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Actions\Register as RegisterAction;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\Enums\CpfIdentifier;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;

uses(BuildsRegisterPayload::class);

function bindARegistrationAskingForAUsername(): void
{
    app()->bind(RegisterAction::class, fn ($app): RegisterAction => new class($app->make(PostAuthenticationFlow::class)) extends RegisterAction
    {
        public static function rules(): array
        {
            return [...parent::rules(), 'username' => ['required', 'string']];
        }
    });
}

it('renders the register page', function () {
    $this->assertInertiaPage($this->inertiaGet('/register'), 'Guardian/Register', [
        'identifierField.key' => 'email',
        'identifierField.type' => 'email',
        'loginUrl' => url('/login'),
        'endpoints.submit' => url('/register'),
        'fields' => [],
    ]);
});

test('the page asks for the email as the action does', function () {
    $this->inertiaGet('/register')->assertJsonPath('props.asksEmail', false);

    Guardian::registerIdentifiers(CpfIdentifier::class);
    Guardian::getCurrentOrDefaultFortress()->identifierType(CpfIdentifier::Cpf);

    $this->inertiaGet('/register')->assertJsonPath('props.asksEmail', true);
    expect(app(RegisterAction::class)::rules())->toHaveKey('email');
});

test('submit creates the user and logs them in', function () {
    $this->inertiaPost('/register', $this->registerPayload())->assertRedirect(Guardian::getEmailVerificationPromptUrl());

    $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'name' => 'New User']);
    $this->assertAuthenticated();
});

test('submit validates the payload', function () {
    $this->inertiaPost('/register', $this->registerPayload(['password_confirmation' => 'different']))
        ->assertSessionHasErrors('password');

    $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
});

test('submit rejects an email that is already registered', function () {
    $this->createUser(['email' => 'new@example.com']);

    $this->inertiaPost('/register', $this->registerPayload())
        ->assertSessionHasErrors(['identifier' => RegistrationException::alreadyTaken('identifier', Guardian::getIdentifierType()->label())->errors()['identifier'][0]]);
});

test('submit keeps the fields the application added to the rules', function () {
    bindARegistrationAskingForAUsername();

    $this->inertiaPost('/register', $this->registerPayload(['username' => 'newbie']))->assertRedirect(Guardian::getEmailVerificationPromptUrl());

    $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'username' => 'newbie']);
});

test('submit requires the fields the application added to the rules', function () {
    bindARegistrationAskingForAUsername();

    $this->inertiaPost('/register', $this->registerPayload())->assertSessionHasErrors('username');

    $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
});

test('too many attempts are told under the identifier', function () {
    $this->createUser(['email' => 'new@example.com']);

    for ($i = 0; $i < Guardian::getRegisterFeature()->getMaxAttempts(); $i++) {
        $this->inertiaPost('/register', $this->registerPayload());
    }

    $this->inertiaPost('/register', $this->registerPayload())
        ->assertRedirect()
        ->assertSessionHasErrors('identifier');

    expect(session('errors')->first('identifier'))->toMatch($this->rateLimitedPattern(RegistrationException::class));
});
