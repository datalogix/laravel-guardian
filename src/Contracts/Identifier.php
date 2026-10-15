<?php

namespace Datalogix\Guardian\Contracts;

use BackedEnum;
use Closure;

/**
 * What users sign in with, kept in the column of its value: an enum of the core or of a plugin, registered with
 * `Guardian::registerIdentifiers()`.
 */
interface Identifier extends BackedEnum
{
    /**
     * What the forms call it, translated.
     */
    public function label(): string;

    /**
     * As it is kept and looked for, like without the dots of a document number.
     */
    public function normalize(mixed $value): mixed;

    /**
     * @param  array<int, mixed>  $extra
     * @return array<int, mixed>
     */
    public function rules(array $extra = []): array;

    /**
     * A rule refusing a value another user already has.
     */
    public function unique(string $modelClass, ?string $column = null): Closure;

    /**
     * Whether a unique value can be made up for a user, like a username for one signing up with a social account:
     * otherwise the user is asked for it.
     */
    public function canBeGenerated(): bool;

    /**
     * How the pages show its field, translated.
     *
     * @return array{label: string, type: 'email'|'text', inputmode: 'email'|'numeric'|'text', autocomplete: string|null, placeholder: string|null, mask: string|null, forgotPasswordDescription: string}
     */
    public function field(): array;
}
