<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Validator;

/**
 * Registers a user with the Register action, validated like the page does, and logs it out again.
 */
trait RegistersThroughTheAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function register(array $data): void
    {
        $data += ['name' => 'Test', 'password' => 'Secret-Pass-123!', 'password_confirmation' => 'Secret-Pass-123!'];

        app(Register::class)(Validator::validate($data, Register::rules()));

        Guardian::auth()->logout();
    }
}
