<?php

namespace Datalogix\Guardian\Actions\Concerns;

use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;

trait RemapsIdentifierField
{
    /**
     * The errors name the field as the form shows it, like "Email", not by its key.
     *
     * @return array<string, string>
     */
    public static function validationAttributes(): array
    {
        return ['identifier' => Guardian::getIdentifierType()->label()];
    }

    /**
     * With the identifier of `$fortress`, the current one by default.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function remapIdentifierField(array $data, ?Fortress $fortress = null): array
    {
        if (array_key_exists('email', $data)) {
            $data['email'] = Identifier::Email->normalize($data['email']);
        }

        if (! array_key_exists('identifier', $data)) {
            return $data;
        }

        $identifier = ($fortress ?? Guardian::getCurrentOrDefaultFortress())->getIdentifierType();
        $data['identifier'] = $identifier->normalize($data['identifier']);
        $column = $identifier->value;

        if ($column === 'identifier') {
            return $data;
        }

        $data[$column] = $data['identifier'];
        unset($data['identifier']);

        return $data;
    }
}
