<?php

namespace Datalogix\Guardian\Testing\Fixtures\Enums;

use Datalogix\Guardian\Contracts\SecurityEventType;
use Datalogix\Guardian\Enums\Concerns\HasSecurityEventDefaults;

/**
 * A security event with only the defaults of HasSecurityEventDefaults, so a password reset doesn't undo it: the reset
 * would go through the changed address the event is about.
 */
enum RecoveryAddressAccountEvent: string implements SecurityEventType
{
    use HasSecurityEventDefaults;

    case RecoveryAddressChanged = 'recovery_address_changed';

    public function isSecurityEvent(): bool
    {
        return true;
    }

    public function label(): string
    {
        return 'Your recovery address was changed';
    }

    public function lines(array $details = []): array
    {
        return ['The recovery address of your account was just changed.'];
    }
}
