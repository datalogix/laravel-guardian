<x-guardian::card
    page="register"
    :title="__('Create an account')"
    :description="__('Enter your details to get started')"
>
    <x-guardian::form wire:submit="submit">
        <x-guardian::field :label="__('Name')" name="name" autocomplete="name" autofocus />

        <x-guardian::identifier :identifier-type="$identifierType" />

        @if ($asksEmail)
            <x-guardian::field
                :label="__('Email')"
                name="email"
                type="email"
                autocomplete="email"
                inputmode="email"
                placeholder="email@example.com"
            />
        @endif

        <x-guardian::field :label="__('Password')" name="password" type="password" autocomplete="new-password" />

        <x-guardian::field
            :label="__('Confirm password')"
            name="password_confirmation"
            type="password"
            autocomplete="new-password"
        />

        <x-guardian::slot place="register.fields" />

        <x-guardian::button type="submit" full>{{ __('Create account') }}</x-guardian::button>
    </x-guardian::form>

    @if ($loginUrl = guardian()->getLoginUrl())
        <x-slot:footer>
            <x-guardian::footer :text="__('Already have an account?')" :link-label="__('Log in')" :href="$loginUrl" />
        </x-slot:footer>
    @endif
</x-guardian::card>
