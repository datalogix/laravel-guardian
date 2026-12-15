<x-guardian::card
    page="reset-password"
    :title="__('Reset your password')"
    :description="__('Choose a new password for your account')"
>
    <x-guardian::form wire:submit="submit">
        {{-- The token comes with the link, not in a field: a link cut short is told here. --}}
        @error('token')
            <x-guardian::alert variant="danger" tabindex="-1">{{ $message }}</x-guardian::alert>
        @enderror

        <x-guardian::identifier :identifier-type="$identifierType" :autofocus="$identifier === ''" />

        <x-guardian::field
            :label="__('New password')"
            name="password"
            type="password"
            autocomplete="new-password"
            :autofocus="$identifier !== ''"
        />

        <x-guardian::field
            :label="__('Confirm new password')"
            name="password_confirmation"
            type="password"
            autocomplete="new-password"
        />

        <x-guardian::button type="submit" full>{{ __('Reset password') }}</x-guardian::button>
    </x-guardian::form>
</x-guardian::card>
