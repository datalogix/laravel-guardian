<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Datalogix\Guardian\Actions\Concerns\CreatesAuthenticatableUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Calls the protected method of the CreatesAuthenticatableUser concern, each handler throwing a RuntimeException that
 * names it.
 */
trait CreatesAuthenticatableUserHarness
{
    protected function harness(): object
    {
        return new class
        {
            use CreatesAuthenticatableUser;

            public function create(string $modelClass, array $attributes, array $guardianAttributes = []): Model&Authenticatable
            {
                return $this->createAuthenticatableUser(
                    $modelClass,
                    $attributes,
                    fn (): RuntimeException => new RuntimeException('cannot access'),
                    fn (): RuntimeException => new RuntimeException('duplicate'),
                    fn (): RuntimeException => new RuntimeException('mass assignment'),
                    $guardianAttributes,
                );
            }
        };
    }
}
