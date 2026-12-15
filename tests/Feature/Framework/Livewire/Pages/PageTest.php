<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire\Pages;

use Datalogix\Guardian\Exceptions\AuthenticationStepNotPendingException;
use Datalogix\Guardian\Framework\Livewire\Pages\Page;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Concerns\SkipsWithTallkit;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

pest()->group('livewire');

uses(SkipsWithTallkit::class);

test('a step no longer pending sends the user back to login', function () {
    $page = new class extends Page
    {
        public function render(): string
        {
            return '<div></div>';
        }

        public function finish(): never
        {
            throw AuthenticationStepNotPendingException::forStep('default', 'terms');
        }
    };

    Livewire::test($page::class)
        ->call('finish')
        ->assertRedirect(Guardian::getDefaultFortress()->getLoginUrl());
});

test('an error without a field is told as an alert', function () {
    $this->skipWithTallkit();

    $page = new class extends Page
    {
        public function render(): string
        {
            return '<div></div>';
        }

        public function save(): void
        {
            $this->flashFailure(ValidationException::withMessages(['code' => ['The code expired.', 'Ask for another code.']]));
        }
    };

    Livewire::test($page::class)->call('save');

    expect(session('status'))->toBe('The code expired.');
    expect(session('status_type'))->toBe('danger');
});
