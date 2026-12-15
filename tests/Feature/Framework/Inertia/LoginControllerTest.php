<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Exceptions\LoginException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Support\Security\AccountLoginLimiter;
use Datalogix\Guardian\Testing\Fixtures\Enums\CpfIdentifier;

it('renders the login page with its props', function () {
    $response = $this->inertiaGet('/login');

    $this->assertInertiaPage($response, 'Guardian/Login', [
        'identifierField.key' => 'email',
        'identifierField.type' => 'email',
        'forgotPasswordUrl' => url('/forgot-password'),
        'registerUrl' => url('/register'),
        'endpoints.submit' => url('/login'),
        'status' => null,
    ]);
});

test('the identifier leaves out what it has not', function () {
    $this->inertiaGet('/login')
        ->assertJsonPath('props.identifierField.placeholder', 'email@example.com')
        ->assertJsonMissingPath('props.identifierField.mask');
});

test('the mask of the identifier is a template the pages follow', function () {
    Guardian::registerIdentifiers(CpfIdentifier::class);
    Guardian::getCurrentOrDefaultFortress()->identifierType(CpfIdentifier::Cpf);

    $this->inertiaGet('/login')->assertJsonPath('props.identifierField.mask', '999.999.999-99');
});

test('submit sends an unverified user to the verification prompt', function () {
    $user = $this->createUser(['email' => 'inertia@example.com']);

    $this->inertiaPost('/login', ['identifier' => 'inertia@example.com', 'password' => 'password'])
        ->assertRedirect(Guardian::getEmailVerificationPromptUrl());

    $this->assertAuthenticatedAs($user);
});

test('submit only remembers the user when asked to', function () {
    $this->createUser(['email' => 'inertia@example.com']);
    $recaller = $this->app['auth']->guard()->getRecallerName();

    $forgotten = $this->inertiaPost('/login', ['identifier' => 'inertia@example.com', 'password' => 'password']);
    expect(collect($forgotten->headers->getCookies())->map->getName()->all())->not->toContain($recaller);

    $this->app['auth']->guard()->logout();

    $remembered = $this->inertiaPost('/login', ['identifier' => 'inertia@example.com', 'password' => 'password', 'remember' => true]);
    expect(collect($remembered->headers->getCookies())->map->getName()->all())->toContain($recaller);
});

test('submit redirects to the intended url', function () {
    $this->createUser(['email' => 'inertia@example.com', 'email_verified_at' => now()]);

    $this->withSession(['url.intended' => url('/dashboard')])
        ->inertiaPost('/login', ['identifier' => 'inertia@example.com', 'password' => 'password'])
        ->assertRedirect(url('/dashboard'));
});

test('wrong credentials are told under the identifier', function () {
    $this->createUser(['email' => 'inertia@example.com']);

    $this->inertiaPost('/login', ['identifier' => 'inertia@example.com', 'password' => 'wrong'])
        ->assertSessionHasErrors(['identifier' => LoginException::invalid()->errors()['identifier'][0]]);

    $this->assertGuest();
});

test('too many attempts are told under the identifier', function () {
    $this->createUser(['email' => 'inertia@example.com']);

    for ($i = 0; $i < Guardian::getLoginFeature()->getMaxAttempts(); $i++) {
        $this->inertiaPost('/login', ['identifier' => 'inertia@example.com', 'password' => 'wrong']);
    }

    $this->inertiaPost('/login', ['identifier' => 'inertia@example.com', 'password' => 'wrong'])
        ->assertRedirect()
        ->assertSessionHasErrors('identifier');

    expect(session('errors')->first('identifier'))->toMatch($this->rateLimitedPattern(LoginException::class));
});

test('submit validates the payload', function () {
    $this->inertiaPost('/login', ['identifier' => 'not-an-email'])
        ->assertSessionHasErrors(['identifier', 'password']);
});

test('authenticated users are redirected away from the page', function () {
    $this->actingAs($this->createUser());

    $this->inertiaGet('/login')->assertRedirect(url('/'));
});

test('submit validates with the rules of the bound action', function () {
    $this->app->bind(Login::class, fn ($app): Login => new class($app->make(PostAuthenticationFlow::class), $app->make(AccountLoginLimiter::class)) extends Login
    {
        public static function rules(): array
        {
            return [...parent::rules(), 'captcha' => ['required', 'in:human']];
        }
    });
    $this->createUser(['email' => 'inertia@example.com']);

    $this->inertiaPost('/login', ['identifier' => 'inertia@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('captcha');

    $this->assertGuest();
});
