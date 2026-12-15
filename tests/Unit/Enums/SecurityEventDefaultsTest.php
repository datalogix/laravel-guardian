<?php

namespace Datalogix\Guardian\Tests\Unit\Enums;

use Datalogix\Guardian\Testing\Fixtures\Enums\RecoveryAddressAccountEvent;
use Datalogix\Guardian\Tests\Fixtures\Enums\MixedAccountEvent;

test('an event with the defaults is kept and told with its label and no action', function () {
    $event = RecoveryAddressAccountEvent::RecoveryAddressChanged;

    expect($event->describe())->toBe('Your recovery address was changed')
        ->and($event->isFailure())->toBeFalse()
        ->and($event->isKeptByDefault())->toBeTrue()
        ->and($event->isNotifiedByDefault())->toBeTrue()
        ->and($event->isCausedByApplication())->toBeFalse()
        ->and($event->isRecoverableByPasswordReset())->toBeFalse();
});

test('by default only the security events are told', function () {
    expect(MixedAccountEvent::EmailChanged->isNotifiedByDefault())->toBeTrue()
        ->and(MixedAccountEvent::AvatarChanged->isNotifiedByDefault())->toBeFalse();
});
