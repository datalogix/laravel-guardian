<?php

namespace Datalogix\Guardian\Support\Flow;

use Datalogix\Guardian\Contracts\AuthenticationStep;
use Datalogix\Guardian\Fortress;
use WeakMap;

/**
 * The steps given as a class, built once per request: a fortress outlives the request under Octane or a queue worker,
 * and a step kept on it would carry what it learned in one request into the next.
 */
class AuthenticationStepInstances
{
    /**
     * By name and class: a step replaced by another class is made again.
     *
     * @var WeakMap<Fortress, array<string, AuthenticationStep>>
     */
    protected WeakMap $instances;

    public function __construct()
    {
        $this->instances = new WeakMap;
    }

    /**
     * The same instance for the whole request: a step finds the login waiting on it by comparing itself with the
     * fortress's steps.
     *
     * @param  class-string<AuthenticationStep>  $class
     */
    public function resolve(Fortress $fortress, string $name, string $class): AuthenticationStep
    {
        $steps = $this->instances[$fortress] ?? [];
        $key = "{$name}:{$class}";

        if (! isset($steps[$key])) {
            $steps[$key] = $this->make($fortress, $class);
            $this->instances[$fortress] = $steps;
        }

        return $steps[$key];
    }

    /**
     * @param  class-string<AuthenticationStep>  $class
     */
    protected function make(Fortress $fortress, string $class): AuthenticationStep
    {
        return app($class, ['fortress' => $fortress]);
    }
}
