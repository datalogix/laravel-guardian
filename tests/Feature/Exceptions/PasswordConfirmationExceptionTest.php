<?php

namespace Datalogix\Guardian\Tests\Feature\Exceptions;

use Datalogix\Guardian\Exceptions\PasswordConfirmationException;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Validation\ValidationException;

class PasswordConfirmationExceptionTest extends TestCase
{
    public function test_invalid(): void
    {
        $exception = PasswordConfirmationException::invalid();

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertSame([__('auth.password')], $exception->errors()['password']);
    }

    public function test_rate_limited(): void
    {
        $exception = PasswordConfirmationException::rateLimited(20);

        $this->assertSame(['Too many attempts. Please try again in 20 seconds.'], $exception->errors()['password']);
    }
}
