<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Auth\User as AuthUser;
use Illuminate\Support\Facades\Exceptions;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function ($app) {
    // Neither $fillable nor $guarded: every attribute is guarded.
    $app['config']->set('auth.providers.users.model', (new class extends AuthUser
    {
        protected $table = 'users';
    })::class);

    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()]);
});

test('a model refusing the attributes of the form fails the registration', function () {
    Exceptions::fake();

    try {
        app(Register::class)($this->registerPayload());
        $this->fail('The registration went through.');
    } catch (RegistrationException $exception) {
        expect($exception->errors())->toBe(RegistrationException::unableToRegister()->errors());
    }

    Exceptions::assertReported(MassAssignmentException::class);
    $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
});
