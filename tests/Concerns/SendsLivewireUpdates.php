<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * For the tests of what the persistent middleware does to the updates of a component a page already rendered.
 */
trait SendsLivewireUpdates
{
    // The snapshot of the component the page rendered.
    protected function snapshotOfComponentOn(string $uri): string
    {
        preg_match('/wire:snapshot="([^"]+)"/', $this->get($uri)->assertOk()->getContent(), $matches);

        return htmlspecialchars_decode($matches[1]);
    }

    protected function callOnSnapshot(string $snapshot, string $method): TestResponse
    {
        // As at the end of each request: Livewire applies the persistent middleware once per request.
        Livewire::flushState();

        // As the browser sends it: a JSON body, without asking for JSON back.
        return $this->call('POST', Livewire::getUpdateUri(), server: ['HTTP_X_LIVEWIRE' => '1', 'CONTENT_TYPE' => 'application/json'], content: json_encode([
            'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => [['path' => '', 'method' => $method, 'params' => []]]]],
        ]));
    }
}
