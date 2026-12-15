<x-guardian::card
    page="confirm-password"
    :title="__('Confirm your password')"
    :description="__('This is a secure area. Please confirm your password before continuing.')"
>
    <x-guardian::form wire:submit="submit">
        <x-guardian::field
            :label="__('Password')"
            name="password"
            type="password"
            autocomplete="current-password"
            autofocus
        />

        <x-guardian::button type="submit" full>{{ __('Confirm') }}</x-guardian::button>
    </x-guardian::form>
</x-guardian::card>
