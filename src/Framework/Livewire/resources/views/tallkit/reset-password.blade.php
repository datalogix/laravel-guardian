<div class="space-y-6">
    <x-guardian::slot place="reset-password.top" />

    <tk:section
        title:level="1"
        :title="__('Reset your password')"
        :subtitle="__('Choose a new password for your account')"
    >
        <tk:alert.session />

        <x-guardian::slot place="reset-password.before" />

        <tk:form :alert="false" :toast="false">
            {{-- The token comes with the link, not in a field: a link cut short is told here. --}}
            <tk:error name="token" />

            <x-guardian::identifier :identifier-type="$identifierType" :autofocus="$identifier === ''" />

            <tk:password
                :label="__('New password')"
                placeholder
                name="password"
                required
                autocomplete="new-password"
                :autofocus="$identifier !== ''"
            />

            <tk:password
                :label="__('Confirm new password')"
                placeholder
                name="password_confirmation"
                required
                autocomplete="new-password"
            />

            <tk:submit :label="__('Reset password')" class="w-full" variant="accent" />
        </tk:form>
    </tk:section>

    <x-guardian::slot place="reset-password.after" />
</div>
