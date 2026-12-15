<?php

namespace Datalogix\Guardian\Tests\Fixtures\Enums;

use Datalogix\Guardian\Contracts\SecurityEventType;
use Datalogix\Guardian\Enums\Concerns\HasSecurityEventDefaults;

/**
 * One security event and one that is not, to tell the defaults of each apart.
 */
enum MixedAccountEvent: string implements SecurityEventType
{
    use HasSecurityEventDefaults;

    case EmailChanged = 'email_changed';

    case AvatarChanged = 'avatar_changed';

    public function isSecurityEvent(): bool
    {
        return $this === self::EmailChanged;
    }

    public function label(): string
    {
        return $this->isSecurityEvent() ? 'Your e-mail was changed' : 'Avatar changed';
    }

    public function lines(array $details = []): array
    {
        return [];
    }
}
