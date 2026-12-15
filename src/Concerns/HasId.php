<?php

namespace Datalogix\Guardian\Concerns;

use Datalogix\Guardian\Exceptions\FortressIdConfigurationException;

trait HasId
{
    public const MAX_ID_LENGTH = 20;

    /**
     * Session keys per guard, shared by the fortresses of a guard, live under `guardian.guard.`, beside the
     * `sessionKey()` of each fortress.
     */
    public const RESERVED_IDS = ['guard'];

    protected ?string $id = null;

    /**
     * @throws FortressIdConfigurationException When it is longer than `MAX_ID_LENGTH`, has characters other than `[A-Za-z0-9_-]`, or
     *                                          is one of `RESERVED_IDS`.
     */
    public function id(string $id): static
    {
        if (strlen($id) > static::MAX_ID_LENGTH) {
            throw FortressIdConfigurationException::tooLong($id, static::MAX_ID_LENGTH);
        }

        // It goes into route names and middleware parameters, where a dot or a comma would split it.
        if (preg_match('/^[A-Za-z0-9_-]+$/', $id) !== 1) {
            throw FortressIdConfigurationException::invalid($id);
        }

        if (in_array($id, static::RESERVED_IDS, true)) {
            throw FortressIdConfigurationException::reserved($id);
        }

        $this->id = $id;

        return $this;
    }

    /**
     * For error messages, which may come before the id is set, like in a plugin's `register()`.
     */
    protected function idForMessages(): string
    {
        return $this->id ?? '(no id yet)';
    }

    /**
     * Under the fortress: fortresses share the session, and one must not read what another keeps.
     */
    public function sessionKey(string $suffix): string
    {
        return 'guardian.'.$this->getId().'.'.$suffix;
    }

    /**
     * @throws FortressIdConfigurationException When neither `id()` nor a preset gave one.
     */
    public function getId(): string
    {
        return $this->id ?? throw FortressIdConfigurationException::missing();
    }
}
