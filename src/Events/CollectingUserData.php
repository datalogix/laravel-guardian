<?php

namespace Datalogix\Guardian\Events;

use Datalogix\Guardian\Fortress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use LogicException;

/**
 * Dispatched by a plugin collecting the data of a user, like for an export, never by Guardian: listeners add what
 * they keep with `addSection()`, and the plugin reads them with `sections()`.
 */
class CollectingUserData
{
    use Dispatchable;

    /**
     * @var array<string, mixed>
     */
    protected array $sections = [];

    public function __construct(
        public readonly Fortress $fortress,
        public readonly Model $user,
    ) {}

    /**
     * @param  string  $section  One per plugin, like its ID: two plugins adding the same one would hide each other.
     *
     * @throws LogicException
     */
    public function addSection(string $section, mixed $data): void
    {
        if (array_key_exists($section, $this->sections)) {
            throw new LogicException("The section [{$section}] of the user data was already added.");
        }

        $this->sections[$section] = $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function sections(): array
    {
        return $this->sections;
    }
}
