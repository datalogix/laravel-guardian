<x-guardian::card page="login" :title="__('Log in')" :description="__('Enter your details to access your account')">
    <x-guardian::form wire:submit="submit">
        <x-guardian::identifier :identifier-type="$identifierType" autofocus />

        <div class="space-y-1.5">
            <x-guardian::field
                :label="__('Password')"
                name="password"
                type="password"
                autocomplete="current-password"
            />

            @if ($forgotPasswordUrl = guardian()->getForgotPasswordUrl())
                <div class="text-right text-sm">
                    <a
                        href="{{ $forgotPasswordUrl }}"
                        class="text-zinc-600 underline underline-offset-4 hover:no-underline dark:text-zinc-400"
                    >{{ __('Forgot your password?') }}</a>
                </div>
            @endif
        </div>

        <x-guardian::checkbox name="remember">{{ __('Remember me') }}</x-guardian::checkbox>

        <x-guardian::button type="submit" full>{{ __('Log in') }}</x-guardian::button>
    </x-guardian::form>

    @if ($registerUrl = guardian()->getRegisterUrl())
        <x-slot:footer>
            <x-guardian::footer
                :text="__('Don\'t have an account?')"
                :link-label="__('Register')"
                :href="$registerUrl"
            />
        </x-slot:footer>
    @endif
</x-guardian::card>
