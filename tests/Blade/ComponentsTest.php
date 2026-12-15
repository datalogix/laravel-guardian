<?php

namespace Datalogix\Guardian\Tests\Blade;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

pest()->group('livewire');

beforeEach(function () {
    // What the web middleware shares with the views of a request.
    View::share('errors', new ViewErrorBag);
});

function buttonVariants(): array
{
    return [
        'primary' => ['primary', 'focus:ring-zinc-900/40'],
        'secondary' => ['secondary', 'hover:bg-zinc-50'],
        'danger' => ['danger', 'bg-red-600'],
    ];
}

test('a button is not a submit unless told', function () {
    expect(Blade::render('<x-guardian::button>Save</x-guardian::button>'))->toContain('type="button"');
    expect(Blade::render('<x-guardian::button type="submit">Save</x-guardian::button>'))->toContain('type="submit"');
});

test('a button has the colors of its variant', function (string $variant, string $class) {
    $html = Blade::render("<x-guardian::button variant=\"{$variant}\" class=\"mt-2\">Save</x-guardian::button>");

    expect($html)->toContain($class);
    expect($html)->toContain('mt-2');

    foreach (array_diff(array_column(buttonVariants(), 1), [$class]) as $other) {
        expect($html)->not->toContain($other);
    }
})->with(buttonVariants());

test('a link escapes its address and keeps its classes', function () {
    $html = Blade::render('<x-guardian::link href="/login?a=1&b=2" class="ms-1">Log in</x-guardian::link>');

    expect($html)->toContain('href="/login?a=1&amp;b=2"');
    expect($html)->toMatch('#class="[^"]*underline[^"]*ms-1"#');
    expect($html)->toContain('>Log in</a>');
});

test('a button is disabled during a request', function () {
    expect(Blade::render('<x-guardian::button>Save</x-guardian::button>'))->toContain('wire:loading.attr="disabled"');
});

test('a field keeps a wire:model it is given', function () {
    $html = Blade::render('<x-guardian::field label="Name" name="name" wire:model.live="name" />');

    expect($html)->toContain('wire:model.live="name"');
    expect($html)->not->toContain('wire:model="name"');
    expect(Blade::render('<x-guardian::field label="Name" name="name" />'))->toContain('wire:model="name"');
});

test('a field takes the id and the description it is given', function () {
    $html = Blade::render('<x-guardian::field label="Name" name="name" id="full-name" aria-describedby="name-hint" />');

    expect($html)->toContain('<label for="full-name"');
    expect(substr_count($html, ' id='))->toBe(1);
    expect($html)->toContain('id="full-name"');
    expect(substr_count($html, 'aria-describedby='))->toBe(1);
    expect($html)->toContain('aria-describedby="name-hint"');
});

test('a field tells its error before the description it is given', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['name' => 'The name is required.'])));

    $html = Blade::render('<x-guardian::field label="Name" name="name" id="full-name" aria-describedby="name-hint" />');

    expect(substr_count($html, 'aria-describedby='))->toBe(1);
    expect($html)->toContain('aria-invalid="true" aria-describedby="full-name-error name-hint"');
    expect($html)->toContain('<p id="full-name-error"');
    expect(Blade::render('<x-guardian::field label="Name" name="name" />'))->toContain('<label for="name"');
});

test('a checkbox takes the id and the description it is given', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['terms' => 'Accept the terms.'])));

    $html = Blade::render('<x-guardian::checkbox name="terms" id="accept-terms" aria-describedby="terms-hint">Terms</x-guardian::checkbox>');

    expect($html)->toContain('<label for="accept-terms"');
    expect(substr_count($html, ' id='))->toBe(2);
    expect(substr_count($html, 'aria-describedby='))->toBe(1);
    expect($html)->toContain('aria-describedby="accept-terms-error terms-hint"');
    expect($html)->toContain('<p id="accept-terms-error"');
});

test('a checkbox shows its error', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['terms' => 'Accept the terms.'])));

    $html = Blade::render('<x-guardian::checkbox name="terms">Terms</x-guardian::checkbox>');

    expect($html)->toContain('aria-invalid="true" aria-describedby="terms-error"');
    expect($html)->toContain('Accept the terms.');
});

test('the form takes the focus to the first invalid field after a submit', function () {
    $html = Blade::render('<x-guardian::form wire:submit="submit">fields</x-guardian::form>');

    expect($html)->toContain('wire:submit="submit"');
    expect($html)->toContain('method="post"');
    expect($html)->toContain('x-on:submit="isSubmitting = true"');
    expect($html)->toContain("Livewire.hook('commit'");
    expect($html)->toContain("querySelector('[aria-invalid=true], [role=alert][tabindex=\\'-1\\']')?.focus()");
});

test('an alert in a live region has no role of its own', function () {
    expect(Blade::render('<x-guardian::alert>Saved</x-guardian::alert>'))->toContain('role="status"');
    expect(Blade::render('<x-guardian::alert :live="false">Saved</x-guardian::alert>'))->not->toContain('role=');
});
