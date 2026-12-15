<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\RegistersThroughTheAction;
use Illuminate\Support\Facades\Validator;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(RegistersThroughTheAction::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->registration()->identifierType(Identifier::Username)->emailVerification(isRequired: false)]);
});

test('a username is stored in lower case', function () {
    $this->register(['identifier' => 'JohnDoe', 'email' => 'john@example.com']);

    $this->assertDatabaseHas('users', ['username' => 'johndoe']);
});

test('a username logs in whatever its case', function () {
    $this->register(['identifier' => 'JohnDoe', 'email' => 'john@example.com']);
    Guardian::auth()->logout();

    $data = Validator::validate(['identifier' => 'JOHNDOE', 'password' => 'Secret-Pass-123!'], Login::rules());
    app(Login::class)($data);

    expect(Guardian::isAuthenticated())->toBeTrue();
});
