<x-guardian::card
    page="email-verification-prompt"
    :title="__('Verify your email')"
    :description="__('Click the link we emailed you to verify your address. Didn\'t get it? We can send you another.')"
>
    <x-guardian::form wire:submit="submit">
        <x-guardian::button type="submit" full>{{ __('Resend verification email') }}</x-guardian::button>
    </x-guardian::form>

    @if ($logoutUrl = guardian()->getLogoutUrl())
        <x-slot:footer>
            <form method="POST" action="{{ $logoutUrl }}">
                @csrf
                <button
                    type="submit"
                    class="font-medium text-zinc-900 underline underline-offset-4 hover:no-underline dark:text-zinc-100"
                >
                    {{ __('Log out') }}
                </button>
            </form>
        </x-slot:footer>
    @endif
</x-guardian::card>
