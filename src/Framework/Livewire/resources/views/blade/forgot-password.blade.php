<x-guardian::card
    page="forgot-password"
    :title="__('Forgot your password?')"
    :description="$identifierType->forgotPasswordDescription()"
>
    <x-guardian::form wire:submit="submit">
        <x-guardian::identifier :identifier-type="$identifierType" autofocus />

        <x-guardian::button type="submit" full>{{ __('Send reset link') }}</x-guardian::button>
    </x-guardian::form>

    @if ($loginUrl = guardian()->getLoginUrl())
        <x-slot:footer>
            <x-guardian::footer :text="__('Remembered your password?')" :link-label="__('Log in')" :href="$loginUrl" />
        </x-slot:footer>
    @endif
</x-guardian::card>
