<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Http\Middleware\EnsureAuthenticatedRequirements;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Facades\Route;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->basic()->emailVerification(isRequired: false)
            ->authenticatedRequirement(
                'password-change',
                fn (?Authenticatable $user): bool => $user?->name === 'Expired',
                fn (): UrlGenerator|string => url('/change-password'),
            )
            ->authenticatedRoutes('app', function (Fortress $fortress): void {
                Route::get('/dashboard', fn (): string => 'dashboard')->name('dashboard');

                // Like a plugin's page that asks for the password first.
                Route::get('/change-password', fn (): string => 'change password')
                    ->middleware($fortress->getPasswordConfirmationMiddleware())
                    ->name('change-password');
                Route::post('/change-password', fn (): string => 'changed')->name('change-password.save');
                Route::post('/change-password/check', fn (): string => 'checked')->name('change-password.check');
                Route::post('/change-password/check/again', fn (): string => 'checked again')->name('change-password.check.again');
                Route::get('/change-password/history', fn (): string => 'history')->name('password-history');
                Route::get('/terms', fn (): string => 'terms')->name('terms');
                Route::get('/password/{reason}', fn (string $reason): string => "password {$reason}")->name('password');
                Route::post('/password/{reason}/submit', fn (string $reason): string => "submitted {$reason}")->name('password.submit');
            })
            ->routes('app', function (Fortress $fortress): void {
                Route::get('/profile', fn (): string => 'profile')
                    ->middleware($fortress->getAuthenticatedMiddleware(allowing: ['password-change']))
                    ->name('profile');
            }),
    ]);
});

test('without a fortress it checks the default one', function () {
    Route::middleware(['web', EnsureAuthenticatedRequirements::class])->get('/reports', fn (): string => 'reports');

    $this->actingAs($this->createUser(['name' => 'Expired']))->get('/reports')->assertRedirect('/change-password');
});

test('a user who met every requirement goes on', function () {
    $this->actingAs($this->createUser());

    $this->get('/dashboard')->assertOk()->assertSee('dashboard');
});

test('the first requirement unmet sends to its page and keeps the page asked for', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));

    $this->get('/dashboard')->assertRedirect(url('/change-password'));
    expect(session('url.intended'))->toBe(url('/dashboard'));
});

test('a json request is refused', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));

    $this->getJson('/dashboard')->assertForbidden();
});

test('the page of the requirement and what it posts to go on', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));
    Guardian::markPasswordConfirmed();

    $this->get('/change-password')->assertOk();
    $this->post('/change-password')->assertOk()->assertSee('changed');
    $this->post('/change-password/check')->assertOk()->assertSee('checked');
});

test('what the page of the requirement posts to is found a few names below it', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));

    $this->post('/change-password/check/again')->assertOk()->assertSee('checked again');
});

test('what the page of the requirement posts to is found when its route has parameters', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));
    Guardian::getDefaultFortress()->authenticatedRequirement(
        'password-change',
        fn (?Authenticatable $user): bool => $user?->name === 'Expired',
        fn (): UrlGenerator|string => url('/password/expired'),
    );

    $this->get('/password/expired')->assertOk()->assertSee('password expired');
    $this->post('/password/expired/submit')->assertOk()->assertSee('submitted expired');
    $this->post('/password/other/submit')->assertRedirect(url('/password/expired'));
});

test('another page under the path of the requirement is not let through', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));
    Guardian::markPasswordConfirmed();

    $this->get('/change-password/history')->assertRedirect(url('/change-password'));
});

test('the page of the requirement is found with a trailing slash', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));
    Guardian::markPasswordConfirmed();
    Guardian::getDefaultFortress()->authenticatedRequirement(
        'password-change',
        fn (?Authenticatable $user): bool => $user?->name === 'Expired',
        fn (): UrlGenerator|string => url('/change-password/'),
    );

    $this->get('/change-password')->assertOk();
});

test('a page of the requirement needing the password confirmed does not send the user back and forth', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));

    $this->get('/change-password')->assertRedirect(Guardian::getConfirmPasswordUrl());
    $this->get(Guardian::getConfirmPasswordUrl())->assertOk();
});

test('an earlier requirement unmet wins over the page of a later one', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));
    Guardian::getDefaultFortress()->authenticatedRequirement('accept-terms', fn (): bool => true, fn (): UrlGenerator|string => url('/terms'), before: 'password-change');

    $this->get('/change-password')->assertRedirect(url('/terms'));
    $this->get('/terms')->assertOk();
});

test('a requirement without a page keeps nobody out', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));
    Guardian::getDefaultFortress()->authenticatedRequirement(
        'password-change',
        fn (?Authenticatable $user): bool => $user?->name === 'Expired',
        fn (): null => null,
    );

    $this->get('/dashboard')->assertOk();
});

test('a page lets in the requirements it allows', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));

    $this->get('/profile')->assertOk()->assertSee('profile');
});

test('a check giving a truthy value is unmet', function () {
    $this->actingAs($this->createUser());
    Guardian::getDefaultFortress()->authenticatedRequirement('accept-terms', fn (): int => 1, fn (): UrlGenerator|string => url('/terms'));

    $this->get('/dashboard')->assertRedirect(url('/terms'));
});

test('the page of the requirement is found under a folder of the host', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));
    Guardian::markPasswordConfirmed();
    $this->withServerVariables(['SCRIPT_NAME' => '/app/index.php', 'SCRIPT_FILENAME' => public_path('index.php')]);

    $this->get('http://localhost/app/dashboard')->assertRedirect('http://localhost/app/change-password');
    $this->get('http://localhost/app/change-password')->assertOk();
});

test('what the page of the requirement posts to is found under a folder of the host', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));
    $this->withServerVariables(['SCRIPT_NAME' => '/app/index.php', 'SCRIPT_FILENAME' => public_path('index.php')]);

    $this->post('http://localhost/app/change-password/check')->assertOk()->assertSee('checked');
});

test('a guest is left to the authentication', function () {
    Route::middleware(['web', EnsureAuthenticatedRequirements::class])->get('/reports', fn (): string => 'reports');
    Guardian::getDefaultFortress()->authenticatedRequirement('accept-terms', fn (): bool => true, fn (): UrlGenerator|string => url('/terms'));

    $this->get('/reports')->assertOk();
});

test('a page of the same path on another host is not the page of the requirement', function () {
    $this->actingAs($this->createUser());
    Guardian::getDefaultFortress()->authenticatedRequirement('accept-terms', fn (): bool => true, fn (): string => 'https://legal.example.org/terms');

    $this->get('/terms')->assertRedirect('https://legal.example.org/terms');
});

test('the page of the requirement is found whatever the case of its host', function () {
    $this->actingAs($this->createUser(['name' => 'Expired']));
    Guardian::markPasswordConfirmed();
    Guardian::getDefaultFortress()->authenticatedRequirement(
        'password-change',
        fn (?Authenticatable $user): bool => $user?->name === 'Expired',
        fn (): string => 'http://LOCALHOST/change-password',
    );

    $this->get('/change-password')->assertOk();
});

test('a page whose path only starts like the page of the requirement is not let through', function () {
    $this->actingAs($this->createUser());
    Guardian::getDefaultFortress()->authenticatedRequirement('accept-terms', fn (): bool => true, fn (): UrlGenerator|string => url('/dash'));

    $this->get('/dashboard')->assertRedirect(url('/dash'));
});
