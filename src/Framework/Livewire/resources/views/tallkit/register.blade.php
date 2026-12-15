<div class="space-y-6">
    <x-guardian::slot place="register.top" />

    <tk:section title:level="1" :title="__('Create an account')" :subtitle="__('Enter your details to get started')">
        <tk:alert.session />

        <x-guardian::slot place="register.before" />

        <tk:form :alert="false" :toast="false">
            <tk:input :label="__('Name')" name="name" required autocomplete="name" autofocus />

            <x-guardian::identifier :identifier-type="$identifierType" />

            @if ($asksEmail)
                <tk:input
                    :label="__('Email')"
                    type="email"
                    inputmode="email"
                    placeholder="email@example.com"
                    name="email"
                    required
                    autocomplete="email"
                />
            @endif

            <tk:password :label="__('Password')" placeholder name="password" required autocomplete="new-password" />

            <tk:password
                :label="__('Confirm password')"
                placeholder
                name="password_confirmation"
                required
                autocomplete="new-password"
            />

            <x-guardian::slot place="register.fields" />

            <tk:submit :label="__('Create account')" class="w-full" variant="accent" />
        </tk:form>
    </tk:section>

    <x-guardian::slot place="register.after" />

    @if ($loginUrl = guardian()->getLoginUrl())
        <x-guardian::footer :text="__('Already have an account?')" :link-label="__('Log in')" :href="$loginUrl" />
    @endif
</div>
