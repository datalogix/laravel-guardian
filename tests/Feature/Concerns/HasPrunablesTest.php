<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\Prunables\RecordingPrunable;

test('a prunable the fortress does not need is left out', function () {
    $fortress = Fortress::make()->id('app')
        ->prunable('plans', new RecordingPrunable, when: fn (Fortress $fortress): bool => $fortress->getId() !== 'app')
        ->prunable('trials', new RecordingPrunable);

    expect(array_keys($fortress->getPrunables()))->toBe(['trials']);
    expect(Fortress::make()->id('app')->prunable('plans', new RecordingPrunable, when: fn (): bool => false)->getPrunables())->toBe([]);
});
