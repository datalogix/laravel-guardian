<?php

namespace Datalogix\Guardian\Tests\Feature\Events;

use Datalogix\Guardian\Events\CollectingUserData;
use Datalogix\Guardian\Guardian;
use Illuminate\Support\Facades\Event;
use LogicException;

test('listeners add their sections', function () {
    $user = $this->createUser();
    Event::listen(CollectingUserData::class, fn (CollectingUserData $event) => $event->addSection('orders', [['id' => 1]]));
    Event::listen(CollectingUserData::class, fn (CollectingUserData $event) => $event->addSection('invoices', [['id' => $event->user->getKey()]]));

    event($collecting = new CollectingUserData(Guardian::getDefaultFortress(), $user));

    expect($collecting->sections())->toBe(['orders' => [['id' => 1]], 'invoices' => [['id' => $user->getKey()]]]);
});

test('a section added again is refused', function () {
    $collecting = new CollectingUserData(Guardian::getDefaultFortress(), $this->createUser());
    $collecting->addSection('orders', [['id' => 1]]);

    expect(fn () => $collecting->addSection('orders', [['id' => 2]]))
        ->toThrow(LogicException::class, 'The section [orders] of the user data was already added.');
});
