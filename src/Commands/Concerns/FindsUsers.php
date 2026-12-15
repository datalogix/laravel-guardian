<?php

namespace Datalogix\Guardian\Commands\Concerns;

use Closure;
use Datalogix\Guardian\Exceptions\FortressRegistryConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * For commands taking users by their identifier (e-mail, username...), or by their key with `--id`: the command
 * defines `--id`, and `--fortress=` for resolveFortressWithUsers().
 */
trait FindsUsers
{
    /**
     * The fortress of `--fortress`, or the default one; null, with the error told, for an unknown id or a fortress
     * without a user model.
     */
    protected function resolveFortressWithUsers(): ?Fortress
    {
        try {
            $fortress = Guardian::getFortress($this->option('fortress'));
        } catch (FortressRegistryConfigurationException) {
            $this->error("There is no fortress [{$this->option('fortress')}]: use one of ".implode(', ', array_keys(Guardian::getFortresses())).'.');

            return null;
        }

        if ($fortress->findUserModelClass() === null) {
            $this->error("The fortress [{$fortress->getId()}] has no user model: its users can't be found.");

            return null;
        }

        return $fortress;
    }

    /**
     * The users found, those the fortress keeps out included, and the values, as typed, no user was found for.
     *
     * @param  array<int, string>  $values
     * @return array{0: Collection<int, Model&Authenticatable>, 1: array<int, string>}
     */
    protected function findUsers(Fortress $fortress, array $values): array
    {
        $model = $fortress->getUserModelClass();
        $instance = new $model;
        $byKey = (bool) $this->option('id');
        $column = $byKey ? $instance->getKeyName() : $fortress->getIdentifierType()->value;
        $normalize = $byKey ? $this->keyNormalizer($instance) : fn (mixed $value): string => (string) $fortress->getIdentifierType()->normalize($value);
        $normalized = array_map($normalize, $values);

        // With --id, only what could be a key is looked for: a database like PostgreSQL refuses comparing an integer
        // key with text, like an e-mail typed by mistake.
        $searched = $byKey ? array_values(array_filter($normalized, fn (string $value) => $this->canBeKey($instance, $value))) : $normalized;

        // Users the fortress keeps out are found too, for the command to decide: one blocked after being taken over is
        // the one most to log out.
        $users = $searched === []
            ? $instance->newCollection()
            : $model::query()->whereIn($column, $searched)->get();
        $foundValues = $users->map(fn ($user) => $normalize($user->getAttribute($column)))->all();

        return [$users, array_values(array_filter($values, function (string $value) use ($normalize, $normalized, $foundValues): bool {
            $value = $normalize($value);

            if (in_array($value, $foundValues, true)) {
                return false;
            }

            // A case-insensitive collation (MySQL) finds a user in another case, even for a value normalize() keeps
            // the case of: that one counts as found, unless the value of that case was typed too.
            foreach ($foundValues as $foundValue) {
                if (mb_strtolower($foundValue) === mb_strtolower($value) && ! in_array($foundValue, $normalized, true)) {
                    return false;
                }
            }

            return true;
        }))];
    }

    /**
     * Trims the key, and an integer key typed as "042" is the user 42, as the database finds it.
     *
     * @return Closure(mixed): string
     */
    protected function keyNormalizer(Model $model): Closure
    {
        $isInteger = in_array($model->getKeyType(), ['int', 'integer'], true);

        return function (mixed $value) use ($isInteger): string {
            $value = Str::trim((string) $value);

            // Not cast to int: a number past PHP_INT_MAX would become it, another user.
            return $isInteger && preg_match('/^\d+$/', $value) === 1 ? (ltrim($value, '0') ?: '0') : $value;
        };
    }

    protected function canBeKey(Model $model, string $value): bool
    {
        if (in_array($model->getKeyType(), ['int', 'integer'], true)) {
            $max = (string) PHP_INT_MAX;

            // Normalized, so with no leading zero: a longer number, or a greater one as long, is past any key.
            return preg_match('/^\d+$/', $value) === 1
                && (strlen($value) < strlen($max) || (strlen($value) === strlen($max) && strcmp($value, $max) <= 0));
        }

        return ! $model->usesUniqueIds() || Str::isUuid($value) || Str::isUlid($value);
    }

    /**
     * @param  array<int, string>  $missing
     */
    protected function warnMissing(array $missing): void
    {
        if ($missing !== []) {
            $this->warn('Users not found: '.implode(', ', $missing));
        }
    }
}
