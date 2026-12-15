<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Datalogix\Guardian\Actions\Concerns\RemapsIdentifierField;

/**
 * Calls the protected method of the RemapsIdentifierField concern.
 */
trait RemapsIdentifierFieldHarness
{
    protected function harness(): object
    {
        return new class
        {
            use RemapsIdentifierField;

            public function remap(array $data): array
            {
                return $this->remapIdentifierField($data);
            }
        };
    }
}
