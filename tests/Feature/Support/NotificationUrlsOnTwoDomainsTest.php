<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\RendersQueuedNotifications;

use function Orchestra\Testbench\Pest\defineEnvironment;

// Queued e-mails build their links in a queue worker.

uses(RendersQueuedNotifications::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()->domains(['one.test', 'two.test'])]);
});

test('a queued email links to the domain it was sent from', function () {
    Guardian::setCurrentDomain('two.test');

    [$notification, $user, $context] = $this->resetLinkQueuedFrom('product');

    $request = $this->renderedByAQueueWorker($notification, $user, $context);

    expect($request->getHost())->toBe('two.test')
        ->and(Guardian::getCurrentDomain())->toBe('two.test');
});
