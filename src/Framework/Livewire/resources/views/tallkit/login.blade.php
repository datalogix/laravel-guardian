<div class="space-y-6">
    <x-guardian::slot place="login.top" />

    <tk:section title:level="1" :title="__('Log in')" :subtitle="__('Enter your details to access your account')">
        <tk:alert.session />

        {{-- Outside the form, as on the other pages: a button of the slot doesn't submit it. --}}
        <x-guardian::slot place="login.before" />

        <tk:form :alert="false" :toast="false">
            <x-guardian::identifier :identifier-type="$identifierType" autofocus />

            <div class="space-y-2">
                <tk:password
                    :label="__('Password')"
                    placeholder
                    name="password"
                    required
                    autocomplete="current-password"
                />

                {{-- After the field, not in its label: the tab goes from the identifier to the password. --}}
                @if ($forgotPasswordUrl = guardian()->getForgotPasswordUrl())
                    <div class="text-end">
                        <tk:link :label="__('Forgot your password?')" :href="$forgotPasswordUrl" />
                    </div>
                @endif
            </div>

            <tk:checkbox :label="__('Remember me')" name="remember" />

            <tk:submit :label="__('Log in')" class="w-full" variant="accent" />
        </tk:form>
    </tk:section>

    <x-guardian::slot place="login.after" />

    @if ($registerUrl = guardian()->getRegisterUrl())
        <x-guardian::footer :text="__('Don\'t have an account?')" :link-label="__('Register')" :href="$registerUrl" />
    @endif
</div>
