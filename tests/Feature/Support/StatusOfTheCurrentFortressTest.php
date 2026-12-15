<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Status;

use function Orchestra\Testbench\Pest\defineEnvironment;

pest()->group('livewire', 'inertia');

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [
        Fortress::make()->livewire()->basic(),
        Fortress::make()->inertia()->admin(),
    ]);
});

test('the status goes through the front-end of the current fortress', function () {
    // The default fortress would hand it to tallkit, as an array.
    LivewireAdapter::useTallkit(true);
    app()->instance('tallkit', new class
    {
        public function alert(string $message, ?string $type): void
        {
            session()->flash('status', ['message' => $message, 'type' => $type]);
        }
    });

    Guardian::withCurrentFortress(Guardian::getFortress('admin'), fn () => Status::flash('Hello', 'success'));

    expect(session('status'))->toBe('Hello')
        ->and(session('status_type'))->toBe('success');
});
