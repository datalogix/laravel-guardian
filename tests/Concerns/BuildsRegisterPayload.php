<?php

namespace Datalogix\Guardian\Tests\Concerns;

trait BuildsRegisterPayload
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function registerPayload(array $overrides = []): array
    {
        return [
            'name' => 'New User',
            'identifier' => 'new@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            ...$overrides,
        ];
    }
}
