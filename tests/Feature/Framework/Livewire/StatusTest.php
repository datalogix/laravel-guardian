<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Framework\Livewire\Pages\ForgotPassword;
use Datalogix\Guardian\Support\Status;
use Livewire\Component;
use Livewire\Livewire;

pest()->group('livewire');

/**
 * Stands in for tallkit, which flashes its alert in `status`, as an array with its type.
 */
function withTallkit(): void
{
    LivewireAdapter::useTallkit(true);

    app()->instance('tallkit', new class
    {
        public function alert(string $message, ?string $type): void
        {
            session()->flash('status', ['message' => $message, 'type' => $type]);
        }
    });
}

function savingComponent(): Component
{
    return new class extends Component
    {
        public function save(): void
        {
            Status::flash('Saved', 'success');
        }

        public function render(): string
        {
            return '<div></div>';
        }
    };
}

describe('without tallkit', function () {
    beforeEach(fn () => LivewireAdapter::useTallkit(false));

    test('outside a component it is flashed for the next page', function () {
        Status::flash('Hello', 'success');

        expect(session('status'))->toBe('Hello')
            ->and(session('_flash.new'))->toContain('status');
    });

    test('an action staying on the page shows it once', function () {
        Livewire::test(savingComponent())->call('save');

        expect(session('status'))->toBe('Saved')
            ->and(session('status_type'))->toBe('success')
            ->and(session('_flash.new', []))->not->toContain('status');

        // The next request ages the flash data: the page it leads to does not show it again.
        session()->ageFlashData();

        expect(session('status'))->toBeNull()
            ->and(session('status_type'))->toBeNull();
    });

    test('told before a redirect it is kept for the next page', function () {
        $user = $this->createUser();

        Livewire::test(ForgotPassword::class)->set('identifier', $user->email)->call('submit')->assertRedirect();

        expect(session('_flash.new'))->toContain('status')->toContain('status_type');
    });
});

describe('with tallkit', function () {
    beforeEach(fn () => withTallkit());

    test('it is flashed by tallkit', function () {
        Status::flash('Hello', 'success');

        expect(session('status'))->toBe(['message' => 'Hello', 'type' => 'success'])
            ->and(session('_flash.new'))->toContain('status');
    });

    test('an action staying on the page shows it once', function () {
        Livewire::test(savingComponent())->call('save');

        expect(session('status'))->toBe(['message' => 'Saved', 'type' => 'success'])
            ->and(session('_flash.new', []))->not->toContain('status');

        // The next request ages the flash data: the page it leads to does not show it again.
        session()->ageFlashData();

        expect(session('status'))->toBeNull()
            ->and(session('status_type'))->toBeNull();
    });
});
