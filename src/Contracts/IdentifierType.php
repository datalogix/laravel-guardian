<?php

namespace Datalogix\Guardian\Contracts;

use BackedEnum;

/**
 * What users log in with, kept in the column of its value: an enum of the core or of a plugin, registered with
 * `Guardian::registerIdentifiers()`. String-backed: the registry refuses another backing.
 *
 * @property-read string $value
 */
interface IdentifierType extends BackedEnum
{
    /**
     * What the forms call it, translated.
     */
    public function label(): string;

    /**
     * As it is kept and looked for, like without the dots of a document number. Anything but a string is returned as
     * it is, and normalizing twice gives the same value.
     */
    public function normalize(mixed $value): mixed;

    /**
     * The validation of the identifier field, `required` included. It runs on the value as typed, before `normalize()`:
     * one the mask of `field()` makes, like `123.456.789-09`, must pass.
     *
     * @return array<int, mixed>
     */
    public function rules(): array;

    /**
     * Whether a unique value can be made up for a user, like a username for one registering with a social account:
     * otherwise the user is asked for it.
     */
    public function canBeGenerated(): bool;

    /**
     * How the pages show its field, translated. `mask` is a template of Alpine's `x-mask` (`9` a digit, `a` a letter,
     * `*` either, anything else as is), like `999.999.999-99`: one without a token throws an
     * `IdentifierConfigurationException`.
     *
     * @return array{type: 'email'|'text', inputmode: 'email'|'numeric'|'text', autocomplete: string|null, placeholder: string|null, mask: string|null}
     */
    public function field(): array;

    /**
     * What the forgot-password page asks for, translated, like "Enter your CPF and we'll send you a password reset link."
     */
    public function forgotPasswordDescription(): string;
}
