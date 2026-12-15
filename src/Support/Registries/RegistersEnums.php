<?php

namespace Datalogix\Guardian\Support\Registries;

use BackedEnum;
use Datalogix\Guardian\Exceptions\EnumRegistrationConfigurationException;
use ReflectionEnum;

/**
 * Registers enums implementing a contract, like the account events, keeping their cases by value.
 */
trait RegistersEnums
{
    /**
     * The cases of enums implementing `$contract`, by value: the same enum may be registered again, but no other one
     * may take a value in use.
     *
     * @template T of BackedEnum
     *
     * @param  array<string, T>  $registered
     * @param  array<int, string>  $enums
     * @param  class-string<T>  $contract
     * @return array<string, T>
     *
     * @throws EnumRegistrationConfigurationException When a class is not such an enum backed by strings, or takes a value in use.
     */
    protected function mergeEnumCases(array $registered, array $enums, string $contract): array
    {
        foreach ($enums as $enum) {
            if (! enum_exists($enum) || ! is_subclass_of($enum, $contract)) {
                throw EnumRegistrationConfigurationException::notAnEnumOf($enum, $contract);
            }

            if ((new ReflectionEnum($enum))->getBackingType()?->getName() !== 'string') {
                throw EnumRegistrationConfigurationException::notStringBacked($enum);
            }

            foreach ($enum::cases() as $case) {
                $existing = $registered[$case->value] ?? null;

                if ($existing !== null && $existing !== $case) {
                    throw EnumRegistrationConfigurationException::valueInUse($case->value, $enum, $existing::class);
                }

                $registered[$case->value] = $case;
            }
        }

        return $registered;
    }
}
