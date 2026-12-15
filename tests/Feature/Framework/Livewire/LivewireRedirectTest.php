<?php

namespace Datalogix\Guardian\Tests\Feature\Framework\Livewire;

use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\Redirector;
use Livewire\Component;
use Livewire\Livewire;

pest()->group('livewire');

function redirectingComponent(): Component
{
    return new class extends Component
    {
        public function back(): void
        {
            Redirector::redirectIntended('/home');
        }

        public function backFully(): void
        {
            Redirector::redirectIntended('/home', navigate: false);
        }

        public function away(): void
        {
            Redirector::redirect('/elsewhere', navigate: false);
        }

        public function render(): string
        {
            return '<div></div>';
        }
    };
}

test('an intended redirect in a component goes to the intended page', function () {
    session()->put('url.intended', url('/back-to'));

    Livewire::test(redirectingComponent())->call('back')->assertRedirect(url('/back-to'));

    expect(session('url.intended'))->toBeNull();
});

test('a component redirect navigates unless told otherwise', function () {
    expect(Livewire::test(redirectingComponent())->call('back')->effects['redirectUsingNavigate'] ?? false)->toBeTrue();
    expect(Livewire::test(redirectingComponent())->call('away')->assertRedirect('/elsewhere')->effects)->not->toHaveKey('redirectUsingNavigate');
});

test('an intended redirect in a component loads the whole page when told to', function () {
    expect(Livewire::test(redirectingComponent())->call('backFully')->assertRedirect(url('/home'))->effects)->not->toHaveKey('redirectUsingNavigate');
});

test('a redirect to the login page in a component loads the whole page when told to', function () {
    $component = new class extends Component
    {
        public function logout(): void
        {
            Redirector::redirectToLogin(navigate: false);
        }

        public function render(): string
        {
            return '<div></div>';
        }
    };

    expect(Livewire::test($component)->call('logout')->assertRedirect(Guardian::getLoginUrl())->effects)->not->toHaveKey('redirectUsingNavigate');
});
